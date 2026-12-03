<?php

namespace App\Services\Import;

/**
 * Guards the target table and column names that come from user config.
 *
 * Used by the FormRequests and again at import time, because the names end up in DDL and queries.
 */
class IdentifierValidator
{
    /** Lowercase letters, digits and underscores, not starting with a digit, at most 64 characters (the MySQL limit). */
    public const string PATTERN = '/^[a-z_][a-z0-9_]{0,63}$/';

    /** Prefix of the bookkeeping columns the importer adds to every target table. */
    public const string SOURCE_COLUMN_PREFIX = '_source_';

    /**
     * Application and import-config tables that an import must never write to.
     *
     * @var list<string>
     */
    private const array PROTECTED_TABLES = [
        'users',
        'password_reset_tokens',
        'passkeys',
        'sessions',
        'migrations',
        'jobs',
        'job_batches',
        'failed_jobs',
        'spreadsheets',
        'sheet_tabs',
        'table_mappings',
        'column_mappings',
        'import_runs',
    ];

    /** Every table starting with this prefix (cache, cache_locks, …) is protected. */
    private const string PROTECTED_TABLE_PREFIX = 'cache';

    /**
     * Columns the importer manages itself.
     *
     * @var list<string>
     */
    private const array RESERVED_COLUMNS = ['id', 'created_at', 'updated_at'];

    /**
     * Why a table name is not allowed, or null when it is.
     */
    public function tableNameError(string $table): ?string
    {
        if (preg_match(self::PATTERN, $table) !== 1) {
            return $this->formatError($table);
        }

        if (in_array($table, self::PROTECTED_TABLES, true) || str_starts_with($table, self::PROTECTED_TABLE_PREFIX)) {
            return "The table [{$table}] is used by the application and cannot be an import target.";
        }

        return null;
    }

    /**
     * Why a column name is not allowed, or null when it is.
     */
    public function columnNameError(string $column): ?string
    {
        if (preg_match(self::PATTERN, $column) !== 1) {
            return $this->formatError($column);
        }

        if (in_array($column, self::RESERVED_COLUMNS, true) || str_starts_with($column, self::SOURCE_COLUMN_PREFIX)) {
            return "The column [{$column}] is managed by the importer and cannot be mapped.";
        }

        return null;
    }

    /**
     * @throws InvalidIdentifierException
     */
    public function assertValidTableName(string $table): void
    {
        $error = $this->tableNameError($table);

        if ($error !== null) {
            throw new InvalidIdentifierException($error);
        }
    }

    /**
     * @throws InvalidIdentifierException
     */
    public function assertValidColumnName(string $column): void
    {
        $error = $this->columnNameError($column);

        if ($error !== null) {
            throw new InvalidIdentifierException($error);
        }
    }

    private function formatError(string $name): string
    {
        return "The name [{$name}] must start with a lowercase letter or underscore, contain only lowercase letters, digits and underscores, and be at most 64 characters long.";
    }
}
