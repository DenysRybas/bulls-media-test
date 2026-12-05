<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\DataTypeEnum;
use App\Enums\WriteModeEnum;
use App\Models\ColumnMapping;
use App\Models\SheetTab;
use App\Models\TableMapping;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TableMappingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->post(route('sheet-tabs.table-mappings.store', $sheetTab), $this->payload());

        $response->assertRedirect(route('login'));
        $this->assertDatabaseEmpty('table_mappings');
    }

    public function test_the_create_page_is_displayed(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('sheet-tabs.table-mappings.create', $sheetTab));

        $response->assertInertia(static fn (Assert $page) => $page
            ->component('table-mappings/form')
            ->where('sheetTab.spreadsheet.id', $sheetTab->spreadsheet_id)
            ->where('tableMapping', null)
            ->has('dataTypes', count(DataTypeEnum::cases())));
    }

    public function test_the_edit_page_is_displayed_with_the_columns(): void
    {
        $tableMapping = TableMapping::factory()->hasColumnMappings(2)->create();

        $response = $this->actingAs(User::factory()->create())->get(route('table-mappings.edit', $tableMapping));

        $response->assertInertia(static fn (Assert $page) => $page
            ->component('table-mappings/form')
            ->where('tableMapping.id', $tableMapping->id)
            ->has('tableMapping.column_mappings', 2));
    }

    public function test_a_table_mapping_is_created_with_its_columns_and_key_columns(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('sheet-tabs.table-mappings.store', $sheetTab), $this->payload());

        $response->assertSessionHasNoErrors()->assertRedirect(route('spreadsheets.show', $sheetTab->spreadsheet_id));
        $tableMapping = TableMapping::sole();
        $this->assertSame($sheetTab->id, $tableMapping->sheet_tab_id);
        $this->assertSame('sales', $tableMapping->target_table);
        $this->assertSame(WriteModeEnum::Upsert, $tableMapping->mode);
        $this->assertSame(['order_id'], $tableMapping->key_columns);
        $this->assertSame(
            [
                ['Order ID', 'order_id', DataTypeEnum::String],
                ['Price', 'price', DataTypeEnum::Decimal],
            ],
            $tableMapping->columnMappings()->orderBy('id')->get()
                ->map(static fn (ColumnMapping $columnMapping): array => [$columnMapping->source_column, $columnMapping->target_column, $columnMapping->data_type])
                ->all(),
        );
    }

    public function test_append_mode_stores_no_key_columns(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('sheet-tabs.table-mappings.store', $sheetTab), $this->payload(['mode' => 'append']));

        $response->assertSessionHasNoErrors();
        $this->assertNull(TableMapping::sole()->key_columns);
    }

    public function test_updating_replaces_the_columns_even_when_target_names_are_swapped(): void
    {
        $tableMapping = TableMapping::factory()->upsert(['order_id'])->create(['target_table' => 'sales']);
        $tableMapping->columnMappings()->createMany([
            ['source_column' => 'Order ID', 'target_column' => 'order_id'],
            ['source_column' => 'Code', 'target_column' => 'code'],
        ]);

        $response = $this->actingAs(User::factory()->create())->put(route('table-mappings.update', $tableMapping), $this->payload([
            'target_table' => 'orders',
            'columns' => [
                ['source_column' => 'Order ID', 'target_column' => 'code', 'data_type' => 'string', 'is_key' => true],
                ['source_column' => 'Code', 'target_column' => 'order_id', 'data_type' => 'string', 'is_key' => false],
            ],
        ]));

        $response->assertSessionHasNoErrors()->assertRedirect(route('spreadsheets.show', $tableMapping->sheetTab->spreadsheet_id));
        $tableMapping->refresh();
        $this->assertSame('orders', $tableMapping->target_table);
        $this->assertSame(['code'], $tableMapping->key_columns);
        $this->assertSame(
            ['Order ID' => 'code', 'Code' => 'order_id'],
            $tableMapping->columnMappings()->orderBy('id')->pluck('target_column', 'source_column')->all(),
        );
    }

    #[TestWith(['Sales Table', 'The name [Sales Table] must start with a lowercase letter or underscore, contain only lowercase letters, digits and underscores, and be at most 64 characters long.'])]
    #[TestWith(['users', 'The table [users] is used by the application and cannot be an import target.'])]
    public function test_an_unsafe_target_table_is_rejected(string $targetTable, string $message): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('sheet-tabs.table-mappings.store', $sheetTab), $this->payload(['target_table' => $targetTable]));

        $response->assertInvalid(['target_table' => $message]);
        $this->assertDatabaseEmpty('table_mappings');
    }

    public function test_a_reserved_target_column_is_rejected(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('sheet-tabs.table-mappings.store', $sheetTab), $this->payload([
            'columns' => [['source_column' => 'ID', 'target_column' => 'id', 'data_type' => 'integer', 'is_key' => true]],
        ]));

        $response->assertInvalid(['columns.0.target_column' => 'The column [id] is managed by the importer and cannot be mapped.']);
    }

    public function test_a_target_column_cannot_be_used_twice(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('sheet-tabs.table-mappings.store', $sheetTab), $this->payload([
            'columns' => [
                ['source_column' => 'Order ID', 'target_column' => 'order_id', 'data_type' => 'string', 'is_key' => true],
                ['source_column' => 'Order', 'target_column' => 'order_id', 'data_type' => 'string', 'is_key' => false],
            ],
        ]));

        $response->assertInvalid(['columns.1.target_column' => 'This target column is used more than once.']);
    }

    public function test_upsert_needs_a_key_column(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('sheet-tabs.table-mappings.store', $sheetTab), $this->payload([
            'columns' => [['source_column' => 'Order ID', 'target_column' => 'order_id', 'data_type' => 'string', 'is_key' => false]],
        ]));

        $response->assertInvalid(['columns' => 'Upsert needs at least one key column.']);
    }

    public function test_a_text_column_cannot_be_a_key(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('sheet-tabs.table-mappings.store', $sheetTab), $this->payload([
            'columns' => [['source_column' => 'Order ID', 'target_column' => 'order_id', 'data_type' => 'text', 'is_key' => true]],
        ]));

        $response->assertInvalid(['columns.0.is_key' => 'A text column cannot be a key. Use the string type instead.']);
    }

    public function test_a_table_mapping_can_be_deleted_with_its_columns(): void
    {
        $tableMapping = TableMapping::factory()->hasColumnMappings(2)->create();

        $response = $this->actingAs(User::factory()->create())->delete(route('table-mappings.destroy', $tableMapping));

        $response->assertRedirect(route('spreadsheets.show', $tableMapping->sheetTab->spreadsheet_id));
        $this->assertModelMissing($tableMapping);
        $this->assertDatabaseEmpty('column_mappings');
    }

    /**
     * A valid upsert mapping of two columns, keyed by order_id.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'target_table' => 'sales',
            'mode' => 'upsert',
            'is_active' => true,
            'columns' => [
                ['source_column' => 'Order ID', 'target_column' => 'order_id', 'data_type' => 'string', 'is_key' => true],
                ['source_column' => 'Price', 'target_column' => 'price', 'data_type' => 'decimal', 'is_key' => false],
            ],
            ...$overrides,
        ];
    }
}
