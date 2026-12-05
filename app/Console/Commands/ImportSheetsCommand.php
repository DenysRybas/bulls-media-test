<?php

namespace App\Console\Commands;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTriggerEnum;
use App\Repositories\SpreadsheetRepository;
use App\Services\Import\SpreadsheetImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Imports the active spreadsheets, or one spreadsheet, in this process, one after another.
 * Runs daily from the scheduler; "Run now" in the UI uses queued jobs instead.
 * An unexpected error in one spreadsheet is reported and the others are still imported.
 */
#[Signature('sheets:import
    {--spreadsheet= : ID of one spreadsheet to import, even if it is inactive}
    {--scheduled : Record the runs as started by the scheduler}')]
#[Description('Import the configured Google Sheets into the database')]
class ImportSheetsCommand extends Command
{
    public function handle(SpreadsheetImporter $spreadsheetImporter, SpreadsheetRepository $spreadsheetRepository): int
    {
        $spreadsheetId = $this->option('spreadsheet');

        if ($spreadsheetId !== null) {
            $spreadsheet = $spreadsheetRepository->find((int) $spreadsheetId);

            if ($spreadsheet === null) {
                $this->error("Spreadsheet [{$spreadsheetId}] does not exist.");

                return self::FAILURE;
            }

            $toImport = collect([$spreadsheet]);
        } else {
            $toImport = $spreadsheetRepository->active();
        }

        if ($toImport->isEmpty()) {
            $this->warn('There are no active spreadsheets to import.');

            return self::SUCCESS;
        }

        $trigger = $this->option('scheduled') ? ImportTriggerEnum::Schedule : ImportTriggerEnum::Cli;
        $hasFailures = false;

        foreach ($toImport as $spreadsheet) {
            try {
                $run = $spreadsheetImporter->import($spreadsheet, $trigger);
            } catch (Throwable $exception) {
                report($exception);
                $hasFailures = true;
                $this->line("{$spreadsheet->name} <fg=red>failed</>: {$exception->getMessage()}");

                continue;
            }

            $failed = $run->status === ImportStatusEnum::Failed;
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
