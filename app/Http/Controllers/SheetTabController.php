<?php

namespace App\Http\Controllers;

use App\Http\Requests\SheetTabRequest;
use App\Models\SheetTab;
use App\Models\Spreadsheet;
use App\Repositories\SheetTabRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Tabs are edited in dialogs on the spreadsheet page, so every action returns there.
 */
class SheetTabController extends Controller
{
    public function __construct(private readonly SheetTabRepository $sheetTabRepository) {}

    public function store(SheetTabRequest $request, Spreadsheet $spreadsheet): RedirectResponse
    {
        $this->sheetTabRepository->create($spreadsheet, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tab added.')]);

        return to_route('spreadsheets.show', $spreadsheet);
    }

    public function update(SheetTabRequest $request, SheetTab $sheetTab): RedirectResponse
    {
        $this->sheetTabRepository->update($sheetTab, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tab updated.')]);

        return to_route('spreadsheets.show', $sheetTab->spreadsheet_id);
    }

    public function destroy(SheetTab $sheetTab): RedirectResponse
    {
        $this->sheetTabRepository->delete($sheetTab);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tab deleted.')]);

        return to_route('spreadsheets.show', $sheetTab->spreadsheet_id);
    }
}
