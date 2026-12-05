<?php

namespace App\Services\Import;

use App\Enums\DataTypeEnum;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Makes sure a target table can hold a table mapping's columns: creates the table, adds missing
 * columns (always nullable) and the unique index that upserts rely on.
 *
 * Existing columns are never altered. MySQL commits DDL implicitly, so call this before writing data.
 */
class SchemaSynchronizer
{
    /**
     * @param  array<string, DataTypeEnum>  $columns  Data type keyed by target column.
     * @param  list<non-empty-string>  $keyColumns  Target columns of the unique key; empty for none.
     * @return list<string> The columns that were added (all of them when the table was created).
     *
     * @throws QueryException When MySQL rejects the change.
     */
    public function sync(string $table, array $columns, array $keyColumns = []): array
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, function (Blueprint $blueprint) use ($columns, $keyColumns): void {
                $blueprint->id();
                $this->addColumns($blueprint, $columns);
                $blueprint->timestamps();

                if ($keyColumns !== []) {
                    $blueprint->unique($keyColumns, $this->keyIndexName($keyColumns));
                }
            });

            return array_keys($columns);
        }

        $existingColumns = array_map(strtolower(...), Schema::getColumnListing($table));
        $missingColumns = array_diff_key($columns, array_flip($existingColumns));
        $needsKeyIndex = $keyColumns !== [] && ! Schema::hasIndex($table, $keyColumns, 'unique');

        if ($missingColumns !== [] || $needsKeyIndex) {
            Schema::table($table, function (Blueprint $blueprint) use ($missingColumns, $needsKeyIndex, $keyColumns): void {
                $this->addColumns($blueprint, $missingColumns);

                if ($needsKeyIndex) {
                    $blueprint->unique($keyColumns, $this->keyIndexName($keyColumns));
                }
            });
        }

        return array_keys($missingColumns);
    }

    /**
     * @param  array<string, DataTypeEnum>  $columns
     */
    private function addColumns(Blueprint $blueprint, array $columns): void
    {
        foreach ($columns as $column => $dataType) {
            $dataType->addColumn($blueprint, $column)->nullable();
        }
    }

    /**
     * A short, stable name, because the default `{table}_{columns}_unique` can pass MySQL's 64-character limit.
     *
     * @param  non-empty-list<non-empty-string>  $keyColumns
     */
    private function keyIndexName(array $keyColumns): string
    {
        return 'import_key_'.substr(md5(implode(',', $keyColumns)), 0, 12);
    }
}
