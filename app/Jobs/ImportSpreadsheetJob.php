<?php

namespace App\Jobs;

use App\Enums\ImportTrigger;
use App\Models\Spreadsheet;
use App\Services\Import\SpreadsheetImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Imports one spreadsheet on the queue. Dispatched by "Run now" in the UI.
 */
class ImportSpreadsheetJob implements ShouldQueue
{
    use Queueable;

    /**
     * Not retried: the importer records every failure on its import run,
     * and a retry would only repeat a half-written import.
     */
    public int $tries = 1;

    public function __construct(
        public Spreadsheet $spreadsheet,
        public ImportTrigger $trigger = ImportTrigger::Manual,
    ) {}

    public function handle(SpreadsheetImporter $importer): void
    {
        $importer->import($this->spreadsheet, $this->trigger);
    }
}
