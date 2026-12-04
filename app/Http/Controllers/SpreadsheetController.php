<?php

namespace App\Http\Controllers;

use App\Http\Requests\SpreadsheetRequest;
use App\Models\Spreadsheet;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SpreadsheetController extends Controller
{
    /**
     * List the spreadsheets with the outcome of their latest import.
     */
    public function index(): Response
    {
        return Inertia::render('spreadsheets/index', [
            'spreadsheets' => Spreadsheet::query()
                ->withCount('sheetTabs')
                ->with(['latestImportRun' => fn (HasOne $query) => $query->withoutMessages()])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('spreadsheets/create');
    }

    public function store(SpreadsheetRequest $request): RedirectResponse
    {
        $spreadsheet = Spreadsheet::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spreadsheet added. Now add the tabs to import.')]);

        return to_route('spreadsheets.show', $spreadsheet);
    }

    /**
     * Show the import config of a spreadsheet (tabs → table mappings → columns) and its recent runs.
     */
    public function show(Spreadsheet $spreadsheet): Response
    {
        $spreadsheet->load([
            'sheetTabs' => fn (HasMany $query) => $query->orderBy('tab_name'),
            'sheetTabs.tableMappings' => fn (HasMany $query) => $query->orderBy('target_table'),
            'sheetTabs.tableMappings.columnMappings' => fn (HasMany $query) => $query->orderBy('id'),
        ]);

        return Inertia::render('spreadsheets/show', [
            'spreadsheet' => $spreadsheet,
            'recentRuns' => $spreadsheet->importRuns()
                ->withoutMessages()
                ->latest('id')
                ->limit(5)
                ->get(),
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
        $spreadsheet->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spreadsheet updated.')]);

        return to_route('spreadsheets.show', $spreadsheet);
    }

    /**
     * Delete the spreadsheet with its config and run log. Imported tables and rows are kept.
     */
    public function destroy(Spreadsheet $spreadsheet): RedirectResponse
    {
        $spreadsheet->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spreadsheet deleted.')]);

        return to_route('spreadsheets.index');
    }
}
