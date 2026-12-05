<?php

namespace App\Repositories;

use App\Models\Spreadsheet;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SpreadsheetRepository
{
    /**
     * Every spreadsheet by name, with its tab count and the outcome of its latest import.
     *
     * @return Collection<int, Spreadsheet>
     */
    public function allWithLatestRun(): Collection
    {
        return Spreadsheet::query()
            ->withCount('sheetTabs')
            ->with(['latestImportRun' => static fn (HasOne $query) => $query->select(ImportRunRepository::LIST_COLUMNS)])
            ->orderBy('name')
            ->get();
    }

    /**
     * The active spreadsheets, in the order they were added.
     *
     * @return Collection<int, Spreadsheet>
     */
    public function active(): Collection
    {
        return Spreadsheet::query()->where('is_active', true)->orderBy('id')->get();
    }

    public function find(int $id): ?Spreadsheet
    {
        return Spreadsheet::query()->find($id);
    }

    /**
     * Load the whole import config: tabs → table mappings → column mappings.
     */
    public function loadImportConfig(Spreadsheet $spreadsheet): Spreadsheet
    {
        return $spreadsheet->load([
            'sheetTabs' => static fn (HasMany $query) => $query->orderBy('tab_name'),
            'sheetTabs.tableMappings' => static fn (HasMany $query) => $query->orderBy('target_table'),
            'sheetTabs.tableMappings.columnMappings' => static fn (HasMany $query) => $query->orderBy('id'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Spreadsheet
    {
        return Spreadsheet::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Spreadsheet $spreadsheet, array $attributes): void
    {
        $spreadsheet->update($attributes);
    }

    /**
     * Delete the spreadsheet with its config and run log (cascade). Imported tables and rows are kept.
     */
    public function delete(Spreadsheet $spreadsheet): void
    {
        $spreadsheet->delete();
    }

    public function markImported(Spreadsheet $spreadsheet, CarbonInterface $importedAt): void
    {
        $spreadsheet->update(['last_imported_at' => $importedAt]);
    }
}
