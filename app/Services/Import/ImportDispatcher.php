<?php

namespace App\Services\Import;

use App\Jobs\ImportSpreadsheetJob;
use App\Models\Spreadsheet;
use App\Repositories\SpreadsheetRepository;

/**
 * "Run now": queues imports outside the daily schedule, one job per spreadsheet.
 */
class ImportDispatcher
{
    public function __construct(private readonly SpreadsheetRepository $spreadsheetRepository) {}

    /**
     * Queue an import of one spreadsheet, even if it is inactive (like `sheets:import --spreadsheet`).
     */
    public function dispatch(Spreadsheet $spreadsheet): void
    {
        ImportSpreadsheetJob::dispatch($spreadsheet);
    }

    /**
     * Queue an import of every active spreadsheet.
     *
     * @return int The number of imports queued.
     */
    public function dispatchAllActive(): int
    {
        $spreadsheets = $this->spreadsheetRepository->active();

        foreach ($spreadsheets as $spreadsheet) {
            $this->dispatch($spreadsheet);
        }

        return $spreadsheets->count();
    }
}
