<?php

namespace Database\Seeders;

use App\Enums\DataType;
use App\Enums\WriteMode;
use App\Models\Spreadsheet;
use Illuminate\Database\Seeder;

/**
 * Example import config for the three demo Google Sheets, so reviewers can run an import straight away.
 *
 * Kyiv and Lviv feed the same `sales` table although Lviv orders its columns differently, spells
 * headers with other casing and spacing, and has an extra Discount column. The Online Shop's
 * Orders tab feeds two tables (`sales` and `products`).
 */
class DemoConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->spreadsheets() as $spreadsheetConfig) {
            $spreadsheet = Spreadsheet::create([
                'name' => $spreadsheetConfig['name'],
                'google_spreadsheet_id' => $spreadsheetConfig['google_spreadsheet_id'],
            ]);

            foreach ($spreadsheetConfig['tabs'] as $tabName => $tableMappings) {
                $sheetTab = $spreadsheet->sheetTabs()->create(['tab_name' => $tabName]);

                foreach ($tableMappings as $tableMappingConfig) {
                    $tableMapping = $sheetTab->tableMappings()->create([
                        'target_table' => $tableMappingConfig['target_table'],
                        'mode' => $tableMappingConfig['mode'],
                        'key_columns' => $tableMappingConfig['key_columns'],
                    ]);

                    foreach ($tableMappingConfig['columns'] as $sourceColumn => [$targetColumn, $dataType]) {
                        $tableMapping->columnMappings()->create([
                            'source_column' => $sourceColumn,
                            'target_column' => $targetColumn,
                            'data_type' => $dataType,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * @return list<array{
     *     name: string,
     *     google_spreadsheet_id: string,
     *     tabs: array<string, list<array{
     *         target_table: string,
     *         mode: WriteMode,
     *         key_columns: list<string>|null,
     *         columns: array<string, array{0: string, 1: DataType}>,
     *     }>>,
     * }>
     */
    private function spreadsheets(): array
    {
        return [
            [
                'name' => 'Kyiv Store',
                'google_spreadsheet_id' => '1nh480FGtk2tHCjNRJfGZuxyOAHJRa8WbKalzPewojAs',
                'tabs' => [
                    'Sales' => [[
                        'target_table' => 'sales',
                        'mode' => WriteMode::Upsert,
                        'key_columns' => ['order_id'],
                        'columns' => [
                            'Order ID' => ['order_id', DataType::String],
                            'Date' => ['sold_on', DataType::Date],
                            'Product Name' => ['product_name', DataType::String],
                            'Price' => ['price', DataType::Decimal],
                            'Amount' => ['quantity', DataType::Integer],
                        ],
                    ]],
                ],
            ],
            [
                'name' => 'Lviv Store',
                'google_spreadsheet_id' => '1fPJMYWglf9NWWcmxBKyWC6rf8i8tgweiAc8oXYpLPJY',
                'tabs' => [
                    'Sales' => [[
                        'target_table' => 'sales',
                        'mode' => WriteMode::Upsert,
                        'key_columns' => ['order_id'],
                        'columns' => [
                            'Order ID' => ['order_id', DataType::String],
                            'Date' => ['sold_on', DataType::Date],
                            'Product Name' => ['product_name', DataType::String],
                            'Price' => ['price', DataType::Decimal],
                            'Amount' => ['quantity', DataType::Integer],
                            'Discount' => ['discount', DataType::Decimal],
                        ],
                    ]],
                ],
            ],
            [
                'name' => 'Online Shop',
                'google_spreadsheet_id' => '14IMZvYNFr3cmd4cvxwoaf9-PrQCaSzytiwNes4p3rNQ',
                'tabs' => [
                    'Orders' => [
                        [
                            'target_table' => 'sales',
                            'mode' => WriteMode::Upsert,
                            'key_columns' => ['order_id'],
                            'columns' => [
                                'Order ID' => ['order_id', DataType::String],
                                'Order Date' => ['sold_on', DataType::Date],
                                'Product Name' => ['product_name', DataType::String],
                                'Unit Price' => ['price', DataType::Decimal],
                                'Qty' => ['quantity', DataType::Integer],
                                'Customer Email' => ['customer_email', DataType::String],
                            ],
                        ],
                        [
                            'target_table' => 'products',
                            'mode' => WriteMode::Upsert,
                            'key_columns' => ['sku'],
                            'columns' => [
                                'SKU' => ['sku', DataType::String],
                                'Product Name' => ['product_name', DataType::String],
                                'Category' => ['category', DataType::String],
                                'Unit Price' => ['price', DataType::Decimal],
                            ],
                        ],
                    ],
                    'Customers' => [[
                        'target_table' => 'customers',
                        'mode' => WriteMode::Upsert,
                        'key_columns' => ['email'],
                        'columns' => [
                            'Email' => ['email', DataType::String],
                            'Full Name' => ['full_name', DataType::String],
                            'Country' => ['country', DataType::String],
                            'Subscribed' => ['is_subscribed', DataType::Boolean],
                        ],
                    ]],
                ],
            ],
        ];
    }
}
