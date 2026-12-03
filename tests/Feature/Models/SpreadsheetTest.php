<?php

namespace Tests\Feature\Models;

use App\Models\ColumnMapping;
use App\Models\ImportRun;
use App\Models\SheetTab;
use App\Models\Spreadsheet;
use App\Models\TableMapping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpreadsheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_spreadsheet_deletes_its_whole_config_and_run_log(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();
        $sheetTab = SheetTab::factory()->for($spreadsheet)->create();
        $tableMapping = TableMapping::factory()->for($sheetTab)->create();
        $columnMapping = ColumnMapping::factory()->for($tableMapping)->create();
        $importRun = ImportRun::factory()->for($spreadsheet)->create();
        $otherSpreadsheetsTab = SheetTab::factory()->create();

        $spreadsheet->delete();

        $this->assertModelMissing($sheetTab);
        $this->assertModelMissing($tableMapping);
        $this->assertModelMissing($columnMapping);
        $this->assertModelMissing($importRun);
        $this->assertModelExists($otherSpreadsheetsTab);
    }
}
