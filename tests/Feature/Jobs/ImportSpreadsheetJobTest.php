<?php

namespace Tests\Feature\Jobs;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTriggerEnum;
use App\Jobs\ImportSpreadsheetJob;
use App\Models\ImportRun;
use App\Models\SheetTab;
use App\Models\Spreadsheet;
use App\Services\Sheets\SheetsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeSheetsClient;
use Tests\TestCase;

class ImportSpreadsheetJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_the_spreadsheet_as_a_manual_run(): void
    {
        $this->app->instance(SheetsClient::class, new FakeSheetsClient);
        $spreadsheet = Spreadsheet::factory()->create();

        ImportSpreadsheetJob::dispatchSync($spreadsheet);

        $run = ImportRun::sole();
        $this->assertSame($spreadsheet->id, $run->spreadsheet_id);
        $this->assertSame(ImportTriggerEnum::Manual, $run->trigger);
        $this->assertSame(ImportStatusEnum::Succeeded, $run->status);
    }

    public function test_records_a_failed_run_when_the_google_credentials_are_missing(): void
    {
        config(['services.google_sheets.credentials' => storage_path('framework/testing/missing-credentials.json')]);
        $sheetTab = SheetTab::factory()->create();

        ImportSpreadsheetJob::dispatchSync($sheetTab->spreadsheet);

        $run = ImportRun::sole();
        $this->assertSame(ImportStatusEnum::Failed, $run->status);
        $this->assertStringContainsString('Could not load the Google credentials', $run->messages[0]['message']);
    }
}
