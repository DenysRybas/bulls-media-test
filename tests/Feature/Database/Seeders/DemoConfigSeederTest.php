<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\DataTypeEnum;
use App\Enums\WriteModeEnum;
use App\Models\SheetTab;
use App\Models\Spreadsheet;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoConfigSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_the_admin_and_the_three_demo_spreadsheets(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@example.com']);
        $this->assertSame(
            ['Kyiv Store', 'Lviv Store', 'Online Shop'],
            Spreadsheet::orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_online_shop_orders_tab_feeds_both_sales_and_products(): void
    {
        $this->seed(DemoConfigSeeder::class);

        $ordersTab = SheetTab::where('tab_name', 'Orders')->with('tableMappings')->sole();

        $this->assertEqualsCanonicalizing(
            ['sales', 'products'],
            $ordersTab->tableMappings->pluck('target_table')->all(),
        );
    }

    public function test_lviv_maps_its_extra_discount_column_into_the_shared_sales_table(): void
    {
        $this->seed(DemoConfigSeeder::class);

        $lvivSales = Spreadsheet::where('name', 'Lviv Store')->sole()
            ->sheetTabs()->sole()
            ->tableMappings()->with('columnMappings')->sole();

        $this->assertSame('sales', $lvivSales->target_table);
        $this->assertSame(WriteModeEnum::Upsert, $lvivSales->mode);
        $this->assertSame(['order_id'], $lvivSales->key_columns);
        $this->assertSame(
            DataTypeEnum::Decimal,
            $lvivSales->columnMappings->firstWhere('source_column', 'Discount')?->data_type,
        );
    }
}
