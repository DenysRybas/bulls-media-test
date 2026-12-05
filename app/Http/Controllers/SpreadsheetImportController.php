<?php

namespace App\Http\Controllers;

use App\Models\Spreadsheet;
use App\Services\Import\ImportDispatcher;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * "Run now": queues imports outside the daily schedule. The results show up in the import runs.
 */
class SpreadsheetImportController extends Controller
{
    public function __construct(private readonly ImportDispatcher $importDispatcher) {}

    /**
     * Queue an import of one spreadsheet, even if it is inactive.
     */
    public function store(Spreadsheet $spreadsheet): RedirectResponse
    {
        $this->importDispatcher->dispatch($spreadsheet);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Import of :name queued.', ['name' => $spreadsheet->name])]);

        return back();
    }

    /**
     * Queue an import of every active spreadsheet.
     */
    public function storeAll(): RedirectResponse
    {
        $queued = $this->importDispatcher->dispatchAllActive();

        Inertia::flash('toast', $queued === 0
            ? ['type' => 'warning', 'message' => __('There are no active spreadsheets to import.')]
            : ['type' => 'success', 'message' => trans_choice(':count import queued.|:count imports queued.', $queued)]);

        return back();
    }
}
