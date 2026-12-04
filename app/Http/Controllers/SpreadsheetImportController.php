<?php

namespace App\Http\Controllers;

use App\Jobs\ImportSpreadsheetJob;
use App\Models\Spreadsheet;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * "Run now": queues imports outside the daily schedule. The results show up in the import runs.
 */
class SpreadsheetImportController extends Controller
{
    /**
     * Queue an import of one spreadsheet, even if it is inactive (like `sheets:import --spreadsheet`).
     */
    public function store(Spreadsheet $spreadsheet): RedirectResponse
    {
        ImportSpreadsheetJob::dispatch($spreadsheet);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Import of :name queued.', ['name' => $spreadsheet->name])]);

        return back();
    }

    /**
     * Queue an import of every active spreadsheet, one job each.
     */
    public function storeAll(): RedirectResponse
    {
        $spreadsheets = Spreadsheet::active()->orderBy('id')->get();

        foreach ($spreadsheets as $spreadsheet) {
            ImportSpreadsheetJob::dispatch($spreadsheet);
        }

        Inertia::flash('toast', $spreadsheets->isEmpty()
            ? ['type' => 'warning', 'message' => __('There are no active spreadsheets to import.')]
            : ['type' => 'success', 'message' => trans_choice(':count import queued.|:count imports queued.', $spreadsheets->count())]);

        return back();
    }
}
