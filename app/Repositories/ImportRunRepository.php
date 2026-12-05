<?php

namespace App\Repositories;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTriggerEnum;
use App\Models\ImportRun;
use App\Models\Spreadsheet;
use App\Services\Import\ImportLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ImportRunRepository
{
    /**
     * Every column but the messages, which can hold a warning for every skipped row. Used by run lists.
     *
     * @var list<string>
     */
    public const array LIST_COLUMNS = [
        'import_runs.id',
        'import_runs.spreadsheet_id',
        'import_runs.trigger',
        'import_runs.status',
        'import_runs.started_at',
        'import_runs.finished_at',
        'import_runs.rows_read',
        'import_runs.rows_written',
        'import_runs.rows_skipped',
        'import_runs.created_at',
        'import_runs.updated_at',
    ];

    /**
     * Every run of every spreadsheet, newest first.
     *
     * @return LengthAwarePaginator<int, ImportRun>
     */
    public function paginate(int $perPage = 25): LengthAwarePaginator
    {
        return ImportRun::query()
            ->select(self::LIST_COLUMNS)
            ->with('spreadsheet:id,name')
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * The latest runs of one spreadsheet, newest first.
     *
     * @return Collection<int, ImportRun>
     */
    public function latestFor(Spreadsheet $spreadsheet, int $limit = 5): Collection
    {
        return $spreadsheet->importRuns()
            ->select(self::LIST_COLUMNS)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function loadSpreadsheet(ImportRun $importRun): ImportRun
    {
        return $importRun->load('spreadsheet:id,name');
    }

    public function start(Spreadsheet $spreadsheet, ImportTriggerEnum $trigger): ImportRun
    {
        return $spreadsheet->importRuns()->create([
            'trigger' => $trigger,
            'status' => ImportStatusEnum::Running,
            'started_at' => now(),
        ]);
    }

    /**
     * Store the outcome, counters and messages collected during the run.
     */
    public function finish(ImportRun $importRun, ImportLog $log): void
    {
        $importRun->update([
            'status' => $log->hasErrors() ? ImportStatusEnum::Failed : ImportStatusEnum::Succeeded,
            'finished_at' => now(),
            'rows_read' => $log->rowsRead,
            'rows_written' => $log->rowsWritten,
            'rows_skipped' => $log->rowsSkipped,
            'messages' => $log->messages(),
        ]);
    }
}
