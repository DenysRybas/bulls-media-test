<?php

namespace App\Http\Controllers;

use App\Http\Requests\SpreadsheetRequest;
use App\Models\Spreadsheet;
use App\Repositories\ImportRunRepository;
use App\Repositories\SpreadsheetRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SpreadsheetController extends Controller
{
    public function __construct(private readonly SpreadsheetRepository $spreadsheets) {}

    /**
     * List the spreadsheets with the outcome of their latest import.
     */
    public function index(): Response
    {
        return Inertia::render('spreadsheets/index', [
            'spreadsheets' => $this->spreadsheets->allWithLatestRun(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('spreadsheets/create');
    }

    public function store(SpreadsheetRequest $request): RedirectResponse
    {
        $spreadsheet = $this->spreadsheets->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spreadsheet added. Now add the tabs to import.')]);

        return to_route('spreadsheets.show', $spreadsheet);
    }

    /**
     * Show the import config of a spreadsheet (tabs → table mappings → columns) and its recent runs.
     */
    public function show(Spreadsheet $spreadsheet, ImportRunRepository $importRuns): Response
    {
        return Inertia::render('spreadsheets/show', [
            'spreadsheet' => $this->spreadsheets->loadImportConfig($spreadsheet),
            'recentRuns' => $importRuns->latestFor($spreadsheet),
        ]);
    }

    public function edit(Spreadsheet $spreadsheet): Response
    {
        return Inertia::render('spreadsheets/edit', [
            'spreadsheet' => $spreadsheet,
        ]);
    }

    public function update(SpreadsheetRequest $request, Spreadsheet $spreadsheet): RedirectResponse
    {
        $this->spreadsheets->update($spreadsheet, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spreadsheet updated.')]);

        return to_route('spreadsheets.show', $spreadsheet);
    }

    /**
     * Delete the spreadsheet with its config and run log. Imported tables and rows are kept.
     */
    public function destroy(Spreadsheet $spreadsheet): RedirectResponse
    {
        $this->spreadsheets->delete($spreadsheet);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spreadsheet deleted.')]);

        return to_route('spreadsheets.index');
    }
}
