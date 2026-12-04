<?php

namespace App\Services\Import;

use App\Enums\DataType;
use App\Enums\ImportStatus;
use App\Enums\ImportTrigger;
use App\Enums\WriteMode;
use App\Models\ColumnMapping;
use App\Models\ImportRun;
use App\Models\SheetTab;
use App\Models\Spreadsheet;
use App\Models\TableMapping;
use App\Services\Sheets\SheetsClient;
use App\Services\Sheets\SheetsException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Throwable;

/**
 * Imports one spreadsheet: fetch its tabs, match columns by header, cast the values,
 * create missing tables and columns, then write every table mapping. Records an import run.
 *
 * Bad rows and missing columns are skipped and logged; they never stop the import.
 */
class SpreadsheetImporter
{
    public function __construct(
        private readonly SheetsClient $sheets,
        private readonly HeaderResolver $headerResolver,
        private readonly ValueCaster $valueCaster,
        private readonly IdentifierValidator $identifierValidator,
        private readonly SchemaSynchronizer $schemaSynchronizer,
        private readonly TableWriter $tableWriter,
    ) {}

    /**
     * @throws Throwable Unexpected failures, after they are recorded on the run.
     */
    public function import(Spreadsheet $spreadsheet, ImportTrigger $trigger): ImportRun
    {
        $run = $spreadsheet->importRuns()->create([
            'trigger' => $trigger,
            'status' => ImportStatus::Running,
            'started_at' => now(),
        ]);

        $log = new ImportLog;

        try {
            $this->run($spreadsheet, $log);
        } catch (SheetsException $exception) {
            $log->error($exception->getMessage());
        } catch (Throwable $exception) {
            $log->error('Unexpected error: '.$exception->getMessage());
            $this->finish($run, $log);

            throw $exception;
        }

        $this->finish($run, $log);

        if ($run->status === ImportStatus::Succeeded) {
            $spreadsheet->update(['last_imported_at' => $run->finished_at]);
        }

        return $run;
    }

    private function run(Spreadsheet $spreadsheet, ImportLog $log): void
    {
        $sheetTabs = $spreadsheet->sheetTabs()
            ->active()
            ->with(['tableMappings' => fn (HasMany $query) => $query->active()->with('columnMappings')])
            ->get();

        if ($sheetTabs->isEmpty()) {
            $log->warning('The spreadsheet has no active tabs to import.');

            return;
        }

        $tabNames = array_values(array_map(fn (SheetTab $sheetTab): string => $sheetTab->tab_name, $sheetTabs->all()));
        $tabValues = $this->sheets->getTabValues($spreadsheet->google_spreadsheet_id, $tabNames);
        $plans = [];

        foreach ($sheetTabs as $sheetTab) {
            if (! array_key_exists($sheetTab->tab_name, $tabValues)) {
                $log->error('The tab does not exist in the spreadsheet.', ['tab' => $sheetTab->tab_name]);

                continue;
            }

            $rows = $tabValues[$sheetTab->tab_name];
            $headerRow = $rows[$sheetTab->header_row - 1] ?? [];
            $dataRows = array_filter(
                array_slice($rows, $sheetTab->header_row, preserve_keys: true),
                fn (array $row): bool => ! $this->isBlank($row),
            );

            $log->rowsRead += count($dataRows);

            foreach ($sheetTab->tableMappings as $tableMapping) {
                $plan = $this->prepare($sheetTab, $tableMapping, $headerRow, $dataRows, $log);

                if ($plan !== null) {
                    $plans[] = $plan;
                }
            }
        }

        // MySQL commits DDL implicitly, so all schema changes happen before any data is written.
        foreach ($plans as $index => $plan) {
            try {
                $this->schemaSynchronizer->sync($plan['table'], $plan['columns'], $plan['keyColumns']);
            } catch (QueryException $exception) {
                $log->error('Could not update the table structure: '.$this->describe($exception), $plan['context']);
                unset($plans[$index]);
            }
        }

        foreach ($plans as $plan) {
            try {
                $log->rowsWritten += $this->tableWriter->write($plan['table'], $plan['mode'], $plan['rows'], $plan['keyColumns']);
            } catch (QueryException $exception) {
                $log->error('Could not write the rows: '.$this->describe($exception), $plan['context']);
            }
        }
    }

    /**
     * Validate a table mapping, find its columns in the header row and cast its rows.
     *
     * @param  list<mixed>  $headerRow
     * @param  array<int, list<mixed>>  $dataRows  Keyed by zero-based row index in the tab.
     * @return array{
     *     table: string,
     *     mode: WriteMode,
     *     keyColumns: list<non-empty-string>,
     *     columns: array<string, DataType>,
     *     rows: list<array<string, mixed>>,
     *     context: array{tab: string, table: string},
     * }|null Null when the mapping cannot be imported (the reason is logged).
     */
    private function prepare(SheetTab $sheetTab, TableMapping $tableMapping, array $headerRow, array $dataRows, ImportLog $log): ?array
    {
        $table = $tableMapping->target_table;
        $context = ['tab' => $sheetTab->tab_name, 'table' => $table];
        $keyColumns = $tableMapping->mode === WriteMode::Upsert ? ($tableMapping->key_columns ?? []) : [];

        $configError = $this->configError($tableMapping, $keyColumns);

        if ($configError !== null) {
            $log->error($configError, $context);

            return null;
        }

        $sourceColumns = array_values(array_map(fn (ColumnMapping $columnMapping): string => $columnMapping->source_column, $tableMapping->columnMappings->all()));
        $resolution = $this->headerResolver->resolve($headerRow, $sourceColumns);

        foreach ($resolution->duplicated as $sourceColumn) {
            $log->warning("The header \"{$sourceColumn}\" occurs more than once; the first one is used.", $context);
        }

        /** @var array<string, ColumnMapping> $columnMappings Keyed by target column. */
        $columnMappings = [];

        foreach ($tableMapping->columnMappings as $columnMapping) {
            if (array_key_exists($columnMapping->source_column, $resolution->indexes)) {
                $columnMappings[$columnMapping->target_column] = $columnMapping;

                continue;
            }

            if (in_array($columnMapping->target_column, $keyColumns, true)) {
                $log->error("The key column header \"{$columnMapping->source_column}\" was not found in the tab.", $context);

                return null;
            }

            $log->warning("The header \"{$columnMapping->source_column}\" was not found in the tab; the column is skipped.", $context);
        }

        if ($columnMappings === []) {
            $log->error('None of the mapped headers were found in the tab.', $context);

            return null;
        }

        $rows = [];

        foreach ($dataRows as $rowIndex => $dataRow) {
            $row = $this->castRow($dataRow, $columnMappings, $resolution->indexes, $keyColumns, $context + ['row' => $rowIndex + 1], $log);

            if ($row === null) {
                $log->rowsSkipped++;

                continue;
            }

            $rows[] = $row;
        }

        return [
            'table' => $table,
            'mode' => $tableMapping->mode,
            'keyColumns' => $keyColumns,
            'columns' => array_map(fn (ColumnMapping $columnMapping): DataType => $columnMapping->data_type, $columnMappings),
            'rows' => $rows,
            'context' => $context,
        ];
    }

    /**
     * Re-check what the UI validates, because the names end up in DDL and queries.
     *
     * @param  list<non-empty-string>  $keyColumns
     */
    private function configError(TableMapping $tableMapping, array $keyColumns): ?string
    {
        $targetColumns = $tableMapping->columnMappings->pluck('data_type', 'target_column');

        $error = $this->identifierValidator->tableNameError($tableMapping->target_table);

        foreach ($targetColumns->keys() as $targetColumn) {
            $error ??= $this->identifierValidator->columnNameError($targetColumn);
        }

        if ($error !== null) {
            return $error;
        }

        if ($tableMapping->mode === WriteMode::Upsert && $keyColumns === []) {
            return 'An upsert mapping needs at least one key column.';
        }

        foreach ($keyColumns as $keyColumn) {
            $dataType = $targetColumns->get($keyColumn);

            if ($dataType === null) {
                return "The key column [{$keyColumn}] is not one of the mapped columns.";
            }

            if (! $dataType->canBeKey()) {
                return "The key column [{$keyColumn}] is of type text, which cannot be a key.";
            }
        }

        return null;
    }

    /**
     * @param  list<mixed>  $dataRow
     * @param  array<string, ColumnMapping>  $columnMappings  Keyed by target column.
     * @param  array<string, int>  $indexes  Column index keyed by source column.
     * @param  list<string>  $keyColumns
     * @param  array{tab: string, table: string, row: int}  $context
     * @return array<string, mixed>|null Null when the row is skipped (the reason is logged).
     */
    private function castRow(array $dataRow, array $columnMappings, array $indexes, array $keyColumns, array $context, ImportLog $log): ?array
    {
        $row = [];

        foreach ($columnMappings as $targetColumn => $columnMapping) {
            try {
                $row[$targetColumn] = $this->valueCaster->cast($dataRow[$indexes[$columnMapping->source_column]] ?? null, $columnMapping->data_type);
            } catch (CastException $exception) {
                $log->warning("Row skipped. {$columnMapping->source_column}: {$exception->getMessage()}", $context);

                return null;
            }
        }

        foreach ($keyColumns as $keyColumn) {
            if ($row[$keyColumn] === null) {
                $log->warning("Row skipped. The key column {$columnMappings[$keyColumn]->source_column} is empty.", $context);

                return null;
            }
        }

        return $row;
    }

    /**
     * @param  list<mixed>  $row
     */
    private function isBlank(array $row): bool
    {
        foreach ($row as $cell) {
            if (is_string($cell) ? trim($cell) !== '' : $cell !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * The database error without the SQL, which can hold hundreds of rows of values.
     */
    private function describe(QueryException $exception): string
    {
        return $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
    }

    private function finish(ImportRun $run, ImportLog $log): void
    {
        $run->update([
            'status' => $log->hasErrors() ? ImportStatus::Failed : ImportStatus::Succeeded,
            'finished_at' => now(),
            'rows_read' => $log->rowsRead,
            'rows_written' => $log->rowsWritten,
            'rows_skipped' => $log->rowsSkipped,
            'messages' => $log->messages(),
        ]);
    }
}
