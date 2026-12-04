<?php

namespace App\Console\Commands;

use App\Enums\ImportStatus;
use App\Enums\ImportTrigger;
use App\Models\Spreadsheet;
use App\Services\Import\SpreadsheetImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Imports the active spreadsheets, or one spreadsheet, in this process, one after another.
 * Runs daily from the scheduler; "Run now" in the UI uses queued jobs instead.
 */
#[Signature('sheets:import
    {--spreadsheet= : ID of one spreadsheet to import, even if it is inactive}
    {--scheduled : Record the runs as started by the scheduler}')]
#[Description('Import the configured Google Sheets into the database')]
class ImportSheetsCommand extends Command
{
    public function handle(SpreadsheetImporter $importer): int
    {
        $spreadsheetId = $this->option('spreadsheet');

        if ($spreadsheetId !== null) {
            $spreadsheet = Spreadsheet::find($spreadsheetId);

            if ($spreadsheet === null) {
                $this->error("Spreadsheet [{$spreadsheetId}] does not exist.");

                return self::FAILURE;
            }

            $spreadsheets = collect([$spreadsheet]);
        } else {
            $spreadsheets = Spreadsheet::active()->orderBy('id')->get();
        }

        if ($spreadsheets->isEmpty()) {
            $this->warn('There are no active spreadsheets to import.');

            return self::SUCCESS;
        }

        $trigger = $this->option('scheduled') ? ImportTrigger::Schedule : ImportTrigger::Cli;
        $hasFailures = false;

        foreach ($spreadsheets as $spreadsheet) {
            $run = $importer->import($spreadsheet, $trigger);
            $failed = $run->status === ImportStatus::Failed;
            $hasFailures = $hasFailures || $failed;

            $this->line(sprintf(
                '%s <fg=%s>%s</>: %d read, %d written, %d skipped (run #%d)',
                $spreadsheet->name,
                $failed ? 'red' : 'green',
                $run->status->value,
                $run->rows_read,
                $run->rows_written,
                $run->rows_skipped,
                $run->id,
            ));
        }

        return $hasFailures ? self::FAILURE : self::SUCCESS;
    }
}
