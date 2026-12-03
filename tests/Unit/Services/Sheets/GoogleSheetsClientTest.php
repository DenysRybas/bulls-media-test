<?php

namespace Tests\Unit\Services\Sheets;

use App\Services\Sheets\GoogleSheetsClient;
use App\Services\Sheets\SheetsException;
use Google\Client as GoogleClient;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\Sheets;
use Google\Service\Sheets\BatchGetValuesResponse;
use Google\Service\Sheets\Resource\Spreadsheets;
use Google\Service\Sheets\Resource\SpreadsheetsValues;
use Google\Service\Sheets\Spreadsheet;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;

class GoogleSheetsClientTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private Sheets $sheets;

    private Spreadsheets&MockInterface $spreadsheets;

    private SpreadsheetsValues&MockInterface $values;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sheets = new Sheets(new GoogleClient);
        $this->spreadsheets = Mockery::mock(Spreadsheets::class);
        $this->values = Mockery::mock(SpreadsheetsValues::class);
        $this->sheets->spreadsheets = $this->spreadsheets;
        $this->sheets->spreadsheets_values = $this->values;
    }

    public function test_reads_title_and_tab_names(): void
    {
        $this->spreadsheets->shouldReceive('get')->andReturn($this->spreadsheet('Online Shop', ['Orders', 'Customers']));

        $spreadsheet = (new GoogleSheetsClient($this->sheets))->getSpreadsheet('sheet-1');

        $this->assertSame('Online Shop', $spreadsheet->title);
        $this->assertSame(['Orders', 'Customers'], $spreadsheet->tabNames);
    }

    public function test_fetches_existing_tabs_unformatted_in_requested_order_with_rows_padded(): void
    {
        $this->spreadsheets->shouldReceive('get')->andReturn($this->spreadsheet('Shop', ['Sales', "Bob's Orders"]));
        $this->values->shouldReceive('batchGet')
            ->once()
            ->with('sheet-1', [
                'ranges' => ["'Bob''s Orders'", "'Sales'"],
                'valueRenderOption' => 'UNFORMATTED_VALUE',
                'dateTimeRenderOption' => 'FORMATTED_STRING',
            ])
            ->andReturn(new BatchGetValuesResponse(['valueRanges' => [
                ['range' => "'Bob''s Orders'!A1:Z1000", 'values' => [
                    ['Order ID', 'Date', 'Amount'],
                    ['K-1004', '2026-11-30'],
                ]],
                ['range' => 'Sales!A1:Z1000'],
            ]]));

        $values = (new GoogleSheetsClient($this->sheets))->getTabValues('sheet-1', ["Bob's Orders", 'Missing', 'Sales']);

        $this->assertSame([
            "Bob's Orders" => [
                ['Order ID', 'Date', 'Amount'],
                ['K-1004', '2026-11-30', ''],
            ],
            'Sales' => [],
        ], $values);
    }

    public function test_does_not_call_batch_get_when_no_requested_tab_exists(): void
    {
        $this->spreadsheets->shouldReceive('get')->andReturn($this->spreadsheet('Shop', ['Sales']));
        $this->values->shouldNotReceive('batchGet');

        $values = (new GoogleSheetsClient($this->sheets))->getTabValues('sheet-1', ['Missing']);

        $this->assertSame([], $values);
    }

    public function test_reports_api_error_with_googles_message_instead_of_raw_response_body(): void
    {
        $this->spreadsheets->shouldReceive('get')->andThrow(new GoogleServiceException(
            '{ "error": { "code": 403, "message": "The caller does not have permission", "status": "PERMISSION_DENIED" } }',
            403,
            null,
            [['message' => 'The caller does not have permission', 'domain' => 'global', 'reason' => 'forbidden']],
        ));

        $this->expectException(SheetsException::class);
        $this->expectExceptionMessage('Google Sheets API error for [sheet-1]: The caller does not have permission');

        (new GoogleSheetsClient($this->sheets))->getSpreadsheet('sheet-1');
    }

    /**
     * @param  list<string>  $tabNames
     */
    private function spreadsheet(string $title, array $tabNames): Spreadsheet
    {
        return new Spreadsheet([
            'properties' => ['title' => $title],
            'sheets' => array_map(fn (string $tabName): array => ['properties' => ['title' => $tabName]], $tabNames),
        ]);
    }
}
