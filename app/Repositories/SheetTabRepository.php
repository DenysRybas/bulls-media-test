<?php

namespace App\Repositories;

use App\Models\SheetTab;
use App\Models\Spreadsheet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SheetTabRepository
{
    /**
     * The active tabs of a spreadsheet with their active table mappings and column mappings: what an import reads.
     *
     * @return Collection<int, SheetTab>
     */
    public function activeWithMappings(Spreadsheet $spreadsheet): Collection
    {
        return $spreadsheet->sheetTabs()
            ->where('is_active', true)
            ->with(['tableMappings' => static fn (HasMany $query) => $query->where('is_active', true)->with('columnMappings')])
            ->get();
    }

    public function loadSpreadsheet(SheetTab $sheetTab): SheetTab
    {
        return $sheetTab->load('spreadsheet');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(Spreadsheet $spreadsheet, array $attributes): SheetTab
    {
        return $spreadsheet->sheetTabs()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(SheetTab $sheetTab, array $attributes): void
    {
        $sheetTab->update($attributes);
    }

    /**
     * Delete the tab with its table mappings (cascade). Imported tables and rows are kept.
     */
    public function delete(SheetTab $sheetTab): void
    {
        $sheetTab->delete();
    }
}
