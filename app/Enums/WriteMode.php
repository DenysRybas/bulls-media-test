<?php

namespace App\Enums;

/**
 * How a table mapping writes its rows into the target table.
 */
enum WriteMode: string
{
    /** Insert new rows and update existing ones, matched by the key columns (backed by a unique index). */
    case Upsert = 'upsert';

    /** Always insert. */
    case Append = 'append';

    /** Delete the rows previously imported from this tab, then insert. */
    case Replace = 'replace';

    /**
     * Whether this mode needs key columns (they are allowed only for this mode).
     */
    public function requiresKeyColumns(): bool
    {
        return $this === self::Upsert;
    }
}
