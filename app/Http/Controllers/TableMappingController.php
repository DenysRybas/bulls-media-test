<?php

namespace App\Http\Controllers;

use App\Enums\DataType;
use App\Http\Requests\TableMappingRequest;
use App\Models\SheetTab;
use App\Models\TableMapping;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A table mapping is edited together with its column mappings on one form.
 */
class TableMappingController extends Controller
{
    public function create(SheetTab $sheetTab): Response
    {
        return $this->form($sheetTab, null);
    }

    public function store(TableMappingRequest $request, SheetTab $sheetTab): RedirectResponse
    {
        DB::transaction(function () use ($request, $sheetTab): void {
            $tableMapping = $sheetTab->tableMappings()->create($request->tableMappingAttributes());
            $tableMapping->columnMappings()->createMany($request->columnMappingAttributes());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Table mapping added.')]);

        return to_route('spreadsheets.show', $sheetTab->spreadsheet_id);
    }

    public function edit(TableMapping $tableMapping): Response
    {
        $tableMapping->load(['columnMappings' => fn (HasMany $query) => $query->orderBy('id')]);

        return $this->form($tableMapping->sheetTab, $tableMapping);
    }

    /**
     * Replace the column mappings with the submitted list. They carry no state of their own,
     * and replacing avoids unique-key clashes when target names are swapped between rows.
     */
    public function update(TableMappingRequest $request, TableMapping $tableMapping): RedirectResponse
    {
        DB::transaction(function () use ($request, $tableMapping): void {
            $tableMapping->update($request->tableMappingAttributes());
            $tableMapping->columnMappings()->delete();
            $tableMapping->columnMappings()->createMany($request->columnMappingAttributes());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Table mapping updated.')]);

        return to_route('spreadsheets.show', $tableMapping->sheetTab->spreadsheet_id);
    }

    /**
     * Delete the mapping. The target table and its rows are kept.
     */
    public function destroy(TableMapping $tableMapping): RedirectResponse
    {
        $tableMapping->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Table mapping deleted.')]);

        return to_route('spreadsheets.show', $tableMapping->sheetTab->spreadsheet_id);
    }

    private function form(SheetTab $sheetTab, ?TableMapping $tableMapping): Response
    {
        return Inertia::render('table-mappings/form', [
            'sheetTab' => $sheetTab->load('spreadsheet'),
            'tableMapping' => $tableMapping,
            'dataTypes' => array_column(DataType::cases(), 'value'),
        ]);
    }
}
