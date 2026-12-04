<?php

namespace App\Http\Controllers;

use App\Enums\DataType;
use App\Http\Requests\TableMappingRequest;
use App\Models\SheetTab;
use App\Models\TableMapping;
use App\Repositories\SheetTabRepository;
use App\Repositories\TableMappingRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A table mapping is edited together with its column mappings on one form.
 */
class TableMappingController extends Controller
{
    public function __construct(
        private readonly TableMappingRepository $tableMappings,
        private readonly SheetTabRepository $sheetTabs,
    ) {}

    public function create(SheetTab $sheetTab): Response
    {
        return $this->form($sheetTab, null);
    }

    public function store(TableMappingRequest $request, SheetTab $sheetTab): RedirectResponse
    {
        $this->tableMappings->create(
            $sheetTab,
            $request->tableMappingAttributes(),
            $request->columnMappingAttributes()
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Table mapping added.')]);

        return to_route('spreadsheets.show', $sheetTab->spreadsheet_id);
    }

    public function edit(TableMapping $tableMapping): Response
    {
        return $this->form($tableMapping->sheetTab, $this->tableMappings->loadColumnMappings($tableMapping));
    }

    public function update(TableMappingRequest $request, TableMapping $tableMapping): RedirectResponse
    {
        $this->tableMappings->update(
            $tableMapping,
            $request->tableMappingAttributes(),
            $request->columnMappingAttributes()
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Table mapping updated.')]);

        return to_route('spreadsheets.show', $tableMapping->sheetTab->spreadsheet_id);
    }

    /**
     * Delete the mapping. The target table and its rows are kept.
     */
    public function destroy(TableMapping $tableMapping): RedirectResponse
    {
        $this->tableMappings->delete($tableMapping);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Table mapping deleted.')]);

        return to_route('spreadsheets.show', $tableMapping->sheetTab->spreadsheet_id);
    }

    private function form(SheetTab $sheetTab, ?TableMapping $tableMapping): Response
    {
        return Inertia::render('table-mappings/form', [
            'sheetTab' => $this->sheetTabs->loadSpreadsheet($sheetTab),
            'tableMapping' => $tableMapping,
            'dataTypes' => array_column(DataType::cases(), 'value'),
        ]);
    }
}
