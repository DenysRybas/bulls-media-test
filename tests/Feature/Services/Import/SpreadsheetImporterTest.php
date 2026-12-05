<?php

namespace Tests\Feature\Services\Import;

use App\Enums\DataTypeEnum;
use App\Enums\ImportStatusEnum;
use App\Enums\ImportTriggerEnum;
use App\Models\ColumnMapping;
use App\Models\ImportRun;
use App\Models\SheetTab;
use App\Models\Spreadsheet;
use App\Models\TableMapping;
use App\Services\Import\SpreadsheetImporter;
use App\Services\Sheets\SheetsClient;
use Database\Factories\TableMappingFactory;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fakes\FakeSheetsClient;
use Tests\TestCase;

/**
 * The importer runs DDL, which MySQL commits implicitly, so these tests truncate instead of rolling back
 * and drop the target tables they create.
 */
class SpreadsheetImporterTest extends TestCase
{
    use DatabaseTruncation;

    /** @var list<string> */
    private const array TARGET_TABLES = ['sales', 'products', 'bad-name'];

    private FakeSheetsClient $fakeSheetsClient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dropTargetTables();
        $this->fakeSheetsClient = new FakeSheetsClient;
        $this->app->instance(SheetsClient::class, $this->fakeSheetsClient);
    }

    protected function tearDown(): void
    {
        $this->dropTargetTables();

        parent::tearDown();
    }

    public function test_creates_the_table_and_imports_columns_matched_by_header_name(): void
    {
        $this->freezeSecond();
        $spreadsheet = $this->salesSpreadsheet();
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Sales', [
            ['Amount', ' product  NAME ', 'Discount', 'Price', 'Order ID', 'Date'],
            [5, 'Wireless Mouse', '10%', '$24.99', 'L-2001', '28.11.2026'],
            ['1', '27" Monitor', '0%', '$1,249.00', 'L-2002', '2026-11-29'],
        ]);

        $run = $this->import($spreadsheet);

        $this->assertFalse(Schema::hasColumn('sales', 'discount'));
        $this->assertSame([
            ['order_id' => 'L-2001', 'sold_on' => '2026-11-28', 'product_name' => 'Wireless Mouse', 'price' => '24.9900', 'quantity' => 5],
            ['order_id' => 'L-2002', 'sold_on' => '2026-11-29', 'product_name' => '27" Monitor', 'price' => '1249.0000', 'quantity' => 1],
        ], $this->rows('sales', ['order_id', 'sold_on', 'product_name', 'price', 'quantity']));

        $this->assertSame(ImportStatusEnum::Succeeded, $run->status);
        $this->assertSame([2, 2, 0], [$run->rows_read, $run->rows_written, $run->rows_skipped]);
        $this->assertSame([], $run->messages);
        $this->assertEquals(now(), $spreadsheet->refresh()->last_imported_at);
    }

    public function test_reimport_adds_a_newly_mapped_column_and_updates_rows_without_duplicates(): void
    {
        $spreadsheet = $this->salesSpreadsheet();
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Sales', [
            ['Order ID', 'Date', 'Product Name', 'Price', 'Amount', 'Discount'],
            ['K-1001', '2026-11-28', 'Wireless Mouse', 24.99, 3, 0.1],
            ['K-1002', '2026-11-28', 'USB-C Hub', 49.5, 1, 0],
        ]);
        $this->import($spreadsheet);
        DB::table('sales')->insert(['order_id' => 'OTHER-1', 'product_name' => 'Kept']);
        ColumnMapping::factory()->for($this->salesMapping($spreadsheet))->create([
            'source_column' => 'Discount',
            'target_column' => 'discount',
            'data_type' => DataTypeEnum::Decimal,
        ]);

        $run = $this->import($spreadsheet);

        $this->assertTrue(Schema::hasColumn('sales', 'discount'));
        $this->assertSame([
            ['order_id' => 'K-1001', 'discount' => '0.1000'],
            ['order_id' => 'K-1002', 'discount' => '0.0000'],
            ['order_id' => 'OTHER-1', 'discount' => null],
        ], $this->rows('sales', ['order_id', 'discount']));
        $this->assertSame(ImportStatusEnum::Succeeded, $run->status);
    }

    public function test_append_mode_inserts_the_rows_again_on_every_import(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();
        $this->mapping($this->tab($spreadsheet, 'Sales'), 'sales', TableMapping::factory(), ['Order ID' => 'order_id']);
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Sales', [['Order ID'], ['K-1001']]);

        $this->import($spreadsheet);
        $this->import($spreadsheet);

        $this->assertSame([['order_id' => 'K-1001'], ['order_id' => 'K-1001']], $this->rows('sales', ['order_id']));
    }

    public function test_one_tab_feeds_two_tables(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();
        $sheetTab = $this->tab($spreadsheet, 'Orders');
        $this->mapping($sheetTab, 'sales', TableMapping::factory()->upsert(['order_id']), ['Order ID' => 'order_id', 'SKU' => 'sku']);
        $this->mapping($sheetTab, 'products', TableMapping::factory()->upsert(['sku']), ['SKU' => 'sku', 'Category' => 'category']);
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Orders', [
            ['Order ID', 'SKU', 'Category'],
            ['W-501', 'MS-01', 'Peripherals'],
            ['W-502', 'HB-07', 'Accessories'],
            ['W-503', 'MS-01', 'Peripherals'],
        ]);

        $run = $this->import($spreadsheet);

        $this->assertSame(
            [['order_id' => 'W-501', 'sku' => 'MS-01'], ['order_id' => 'W-502', 'sku' => 'HB-07'], ['order_id' => 'W-503', 'sku' => 'MS-01']],
            $this->rows('sales', ['order_id', 'sku']),
        );
        $this->assertSame(
            [['sku' => 'HB-07', 'category' => 'Accessories'], ['sku' => 'MS-01', 'category' => 'Peripherals']],
            $this->rows('products', ['sku', 'category'], orderBy: 'sku'),
        );
        $this->assertSame([3, 6], [$run->rows_read, $run->rows_written]);
    }

    public function test_skips_and_logs_rows_that_cannot_be_cast_or_have_no_key(): void
    {
        $spreadsheet = $this->salesSpreadsheet();
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Sales', [
            ['Order ID', 'Date', 'Product Name', 'Price', 'Amount'],
            ['L-2001', '2026-11-28', 'Wireless Mouse', 24.99, 5],
            ['L-2002', 'oops', 'Desk Lamp', 15, 2],
            ['', '', '', '', ''],
            ['', '2026-11-29', 'Webcam', 59.9, 1],
        ]);

        $run = $this->import($spreadsheet);

        $this->assertSame([['order_id' => 'L-2001']], $this->rows('sales', ['order_id']));
        $this->assertSame(ImportStatusEnum::Succeeded, $run->status);
        $this->assertSame([3, 1, 2], [$run->rows_read, $run->rows_written, $run->rows_skipped]);
        $this->assertSame([
            ['level' => 'warning', 'message' => 'Row skipped. Date: Cannot read "oops" as a date.', 'tab' => 'Sales', 'table' => 'sales', 'row' => 3],
            ['level' => 'warning', 'message' => 'Row skipped. The key column Order ID is empty.', 'tab' => 'Sales', 'table' => 'sales', 'row' => 5],
        ], $run->messages);
    }

    public function test_skips_a_column_whose_header_is_missing_and_imports_the_rest(): void
    {
        $spreadsheet = $this->salesSpreadsheet();
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Sales', [
            ['Order ID', 'Date', 'Product Name', 'Price'],
            ['K-1001', '2026-11-28', 'Wireless Mouse', 24.99],
        ]);

        $run = $this->import($spreadsheet);

        $this->assertFalse(Schema::hasColumn('sales', 'quantity'));
        $this->assertSame([['order_id' => 'K-1001']], $this->rows('sales', ['order_id']));
        $this->assertSame(ImportStatusEnum::Succeeded, $run->status);
        $this->assertSame([
            ['level' => 'warning', 'message' => 'The header "Amount" was not found in the tab; the column is skipped.', 'tab' => 'Sales', 'table' => 'sales'],
        ], $run->messages);
    }

    public function test_fails_the_mapping_when_the_key_column_header_is_missing(): void
    {
        $spreadsheet = $this->salesSpreadsheet();
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Sales', [
            ['Date', 'Product Name', 'Price', 'Amount'],
            ['2026-11-28', 'Wireless Mouse', 24.99, 3],
        ]);

        $run = $this->import($spreadsheet);

        $this->assertFalse(Schema::hasTable('sales'));
        $this->assertSame(ImportStatusEnum::Failed, $run->status);
        $this->assertSame([
            ['level' => 'error', 'message' => 'The key column header "Order ID" was not found in the tab.', 'tab' => 'Sales', 'table' => 'sales'],
        ], $run->messages);
    }

    public function test_logs_a_missing_tab_and_still_imports_the_other_tabs(): void
    {
        $spreadsheet = $this->salesSpreadsheet();
        $this->mapping($this->tab($spreadsheet, 'Archive'), 'products', TableMapping::factory(), ['SKU' => 'sku']);
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Sales', [['Order ID'], ['K-1001']]);

        $run = $this->import($spreadsheet);

        $this->assertSame([['order_id' => 'K-1001']], $this->rows('sales', ['order_id']));
        $this->assertFalse(Schema::hasTable('products'));
        $this->assertSame(ImportStatusEnum::Failed, $run->status);
        $this->assertContains(['level' => 'error', 'message' => 'The tab does not exist in the spreadsheet.', 'tab' => 'Archive'], $run->messages);
    }

    public function test_records_a_failed_run_when_the_spreadsheet_cannot_be_read(): void
    {
        $spreadsheet = $this->salesSpreadsheet();

        $run = $this->import($spreadsheet);

        $this->assertFalse(Schema::hasTable('sales'));
        $this->assertSame(ImportStatusEnum::Failed, $run->status);
        $this->assertSame([
            ['level' => 'error', 'message' => "Google Sheets API error for [{$spreadsheet->google_spreadsheet_id}]: Requested entity was not found."],
        ], $run->messages);
        $this->assertNull($spreadsheet->refresh()->last_imported_at);
    }

    public function test_refuses_an_invalid_target_table_name_at_import_time(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();
        $this->mapping($this->tab($spreadsheet, 'Sales'), 'bad-name', TableMapping::factory(), ['Order ID' => 'order_id']);
        $this->fakeSheetsClient->setTab($spreadsheet->google_spreadsheet_id, 'Sales', [['Order ID'], ['K-1001']]);

        $run = $this->import($spreadsheet);

        $this->assertFalse(Schema::hasTable('bad-name'));
        $this->assertSame(ImportStatusEnum::Failed, $run->status);
        $this->assertSame('error', $run->messages[0]['level']);
    }

    private function import(Spreadsheet $spreadsheet): ImportRun
    {
        return $this->app->make(SpreadsheetImporter::class)->import($spreadsheet, ImportTriggerEnum::Cli);
    }

    /**
     * A spreadsheet whose Sales tab upserts into `sales` by order ID, like the demo stores.
     */
    private function salesSpreadsheet(): Spreadsheet
    {
        $spreadsheet = Spreadsheet::factory()->create();

        $this->mapping($this->tab($spreadsheet, 'Sales'), 'sales', TableMapping::factory()->upsert(['order_id']), [
            'Order ID' => 'order_id',
            'Date' => ['sold_on', DataTypeEnum::Date],
            'Product Name' => 'product_name',
            'Price' => ['price', DataTypeEnum::Decimal],
            'Amount' => ['quantity', DataTypeEnum::Integer],
        ]);

        return $spreadsheet;
    }

    private function salesMapping(Spreadsheet $spreadsheet): TableMapping
    {
        return $spreadsheet->sheetTabs()->firstOrFail()->tableMappings()->where('target_table', 'sales')->firstOrFail();
    }

    private function tab(Spreadsheet $spreadsheet, string $tabName): SheetTab
    {
        return SheetTab::factory()->for($spreadsheet)->create(['tab_name' => $tabName]);
    }

    /**
     * @param  array<string, string|array{0: string, 1: DataTypeEnum}>  $columns  Target column (string type by default), keyed by header.
     */
    private function mapping(SheetTab $sheetTab, string $targetTable, TableMappingFactory $factory, array $columns): TableMapping
    {
        $tableMapping = $factory->for($sheetTab)->create(['target_table' => $targetTable]);

        foreach ($columns as $header => $target) {
            [$targetColumn, $dataType] = is_array($target) ? $target : [$target, DataTypeEnum::String];

            ColumnMapping::factory()->for($tableMapping)->create([
                'source_column' => $header,
                'target_column' => $targetColumn,
                'data_type' => $dataType,
            ]);
        }

        return $tableMapping;
    }

    /**
     * @param  list<string>  $columns
     * @return list<array<string, mixed>>
     */
    private function rows(string $table, array $columns, string $orderBy = 'order_id'): array
    {
        return DB::table($table)->orderBy($orderBy)->get($columns)->map(static fn (object $row): array => (array) $row)->all();
    }

    private function dropTargetTables(): void
    {
        foreach (self::TARGET_TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }
}
