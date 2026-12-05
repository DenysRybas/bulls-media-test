<?php

namespace App\Services\Import;

use App\Enums\WriteModeEnum;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Writes prepared rows into a target table, in chunks, inside one transaction.
 */
class TableWriter
{
    public const int CHUNK_SIZE = 500;

    /**
     * @param  list<array<string, mixed>>  $rows  Values keyed by target column; every row has the same columns.
     * @param  list<non-empty-string>  $keyColumns  Required for upsert.
     * @return int The number of rows written.
     *
     * @throws InvalidArgumentException When an upsert has no key columns.
     * @throws QueryException When MySQL rejects a row; nothing of this table is written then.
     */
    public function write(string $table, WriteModeEnum $mode, array $rows, array $keyColumns = []): int
    {
        if ($mode === WriteModeEnum::Upsert && $keyColumns === []) {
            throw new InvalidArgumentException('An upsert needs at least one key column.');
        }

        if ($rows === []) {
            return 0;
        }

        $now = now();
        $updateColumns = [...array_keys($rows[0]), 'updated_at'];

        DB::transaction(static function () use ($table, $mode, $rows, $keyColumns, $now, $updateColumns): void {
            foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                $chunk = array_map(static fn (array $row): array => [...$row, 'created_at' => $now, 'updated_at' => $now], $chunk);

                match ($mode) {
                    WriteModeEnum::Upsert => DB::table($table)->upsert($chunk, $keyColumns, $updateColumns),
                    WriteModeEnum::Append => DB::table($table)->insert($chunk),
                };
            }
        });

        return count($rows);
    }
}
