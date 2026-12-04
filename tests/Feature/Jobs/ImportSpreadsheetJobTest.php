<?php

namespace Tests\Feature\Jobs;

use App\Enums\ImportStatus;
use App\Enums\ImportTrigger;
use App\Jobs\ImportSpreadsheetJob;
use App\Models\ImportRun;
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
        $this->assertSame(ImportTrigger::Manual, $run->trigger);
        $this->assertSame(ImportStatus::Succeeded, $run->status);
    }
}
