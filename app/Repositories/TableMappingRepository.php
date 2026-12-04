<?php

namespace App\Repositories;

use App\Models\SheetTab;
use App\Models\TableMapping;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A table mapping is saved together with its column mappings, as one unit.
 */
class TableMappingRepository
{
    public function loadColumnMappings(TableMapping $tableMapping): TableMapping
    {
        return $tableMapping->load(['columnMappings' => fn (HasMany $query) => $query->orderBy('id')]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $columnMappings
     */
    public function create(SheetTab $sheetTab, array $attributes, array $columnMappings): TableMapping
    {
        return DB::transaction(function () use ($sheetTab, $attributes, $columnMappings): TableMapping {
            $tableMapping = $sheetTab->tableMappings()->create($attributes);
            $tableMapping->columnMappings()->createMany($columnMappings);

            return $tableMapping;
        });
    }

    /**
     * Replace the column mappings with the given list. They carry no state of their own,
     * and replacing avoids unique-key clashes when target names are swapped between rows.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $columnMappings
     */
    public function update(TableMapping $tableMapping, array $attributes, array $columnMappings): void
    {
        DB::transaction(function () use ($tableMapping, $attributes, $columnMappings): void {
            $tableMapping->update($attributes);
            $tableMapping->columnMappings()->delete();
            $tableMapping->columnMappings()->createMany($columnMappings);
        });
    }

    /**
     * Delete the mapping with its column mappings (cascade). The target table and its rows are kept.
     */
    public function delete(TableMapping $tableMapping): void
    {
        $tableMapping->delete();
    }
}
