<?php

namespace App\Repositories;

use App\Dto\TableMappingDto;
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
        return $tableMapping->load(['columnMappings' => static fn (HasMany $query) => $query->orderBy('id')]);
    }

    public function create(SheetTab $sheetTab, TableMappingDto $tableMappingDto): TableMapping
    {
        return DB::transaction(static function () use ($sheetTab, $tableMappingDto): TableMapping {
            /** @var TableMapping $tableMapping */
            $tableMapping = $sheetTab->tableMappings()->create($tableMappingDto->attributes->toArray());
            $tableMapping->columnMappings()->createMany($tableMappingDto->columnMappingsToArray());

            return $tableMapping;
        });
    }

    /**
     * Replace the column mappings with the given list. They carry no state of their own,
     * and replacing avoids unique-key clashes when target names are swapped between rows.
     */
    public function update(TableMapping $tableMapping, TableMappingDto $tableMappingDto): void
    {
        DB::transaction(static function () use ($tableMapping, $tableMappingDto): void {
            $tableMapping->update($tableMappingDto->attributes->toArray());
            $tableMapping->columnMappings()->delete();
            $tableMapping->columnMappings()->createMany($tableMappingDto->columnMappingsToArray());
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
