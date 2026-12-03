<?php

namespace Tests\Unit\Services\Import;

use App\Services\Import\IdentifierValidator;
use App\Services\Import\InvalidIdentifierException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IdentifierValidatorTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function malformedNames(): array
    {
        return [
            'empty' => [''],
            'uppercase' => ['Sales'],
            'starts with a digit' => ['2026_sales'],
            'contains a space' => ['daily sales'],
            'contains a dash' => ['daily-sales'],
            'contains a backtick' => ['sales`; drop table users; --'],
            'contains a dot' => ['other_db.sales'],
            'non-ascii letter' => ['продажі'],
            'longer than 64 characters' => [str_repeat('a', 65)],
        ];
    }

    #[DataProvider('malformedNames')]
    public function test_rejects_malformed_table_names(string $name): void
    {
        $this->assertStringContainsString('lowercase letters, digits and underscores', (new IdentifierValidator)->tableNameError($name) ?? '');
    }

    #[DataProvider('malformedNames')]
    public function test_rejects_malformed_column_names(string $name): void
    {
        $this->assertStringContainsString('lowercase letters, digits and underscores', (new IdentifierValidator)->columnNameError($name) ?? '');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function protectedTables(): array
    {
        return [
            'users' => ['users'],
            'migrations' => ['migrations'],
            'jobs' => ['jobs'],
            'failed jobs' => ['failed_jobs'],
            'sessions' => ['sessions'],
            'cache' => ['cache'],
            'cache locks' => ['cache_locks'],
            'any cache-prefixed table' => ['cache_custom'],
            'password reset tokens' => ['password_reset_tokens'],
            'spreadsheets config' => ['spreadsheets'],
            'sheet tabs config' => ['sheet_tabs'],
            'table mappings config' => ['table_mappings'],
            'column mappings config' => ['column_mappings'],
            'import runs log' => ['import_runs'],
        ];
    }

    #[DataProvider('protectedTables')]
    public function test_rejects_protected_tables(string $table): void
    {
        $this->assertSame(
            "The table [{$table}] is used by the application and cannot be an import target.",
            (new IdentifierValidator)->tableNameError($table),
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function reservedColumns(): array
    {
        return [
            'id' => ['id'],
            'created at' => ['created_at'],
            'updated at' => ['updated_at'],
            'source tab id' => ['_source_tab_id'],
            'any source-prefixed column' => ['_source_row'],
        ];
    }

    #[DataProvider('reservedColumns')]
    public function test_rejects_reserved_columns(string $column): void
    {
        $this->assertSame(
            "The column [{$column}] is managed by the importer and cannot be mapped.",
            (new IdentifierValidator)->columnNameError($column),
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function allowedNames(): array
    {
        return [
            'plain' => ['sales'],
            'with digits and underscores' => ['sales_2026'],
            'leading underscore' => ['_staging'],
            'exactly 64 characters' => [str_repeat('a', 64)],
        ];
    }

    #[DataProvider('allowedNames')]
    public function test_accepts_well_formed_unprotected_names(string $name): void
    {
        $validator = new IdentifierValidator;

        $this->assertNull($validator->tableNameError($name));
        $this->assertNull($validator->columnNameError($name));
    }

    public function test_accepts_table_names_that_only_share_a_prefix_with_protected_ones(): void
    {
        $this->assertNull((new IdentifierValidator)->tableNameError('users_import'));
    }

    public function test_accepts_column_names_that_resemble_reserved_ones(): void
    {
        $this->assertNull((new IdentifierValidator)->columnNameError('order_id'));
    }

    public function test_assertion_throws_for_a_rejected_table_name(): void
    {
        $this->expectException(InvalidIdentifierException::class);
        $this->expectExceptionMessage('The table [users] is used by the application and cannot be an import target.');

        (new IdentifierValidator)->assertValidTableName('users');
    }

    public function test_assertion_throws_for_a_rejected_column_name(): void
    {
        $this->expectException(InvalidIdentifierException::class);
        $this->expectExceptionMessage('The column [id] is managed by the importer and cannot be mapped.');

        (new IdentifierValidator)->assertValidColumnName('id');
    }
}
