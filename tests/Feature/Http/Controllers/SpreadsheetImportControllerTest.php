<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ImportTriggerEnum;
use App\Jobs\ImportSpreadsheetJob;
use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SpreadsheetImportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_guests_cannot_run_an_import(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();

        $response = $this->post(route('spreadsheets.import', $spreadsheet));

        $response->assertRedirect(route('login'));
        Queue::assertNothingPushed();
    }

    public function test_run_now_queues_a_manual_import_of_the_spreadsheet_even_if_inactive(): void
    {
        $spreadsheet = Spreadsheet::factory()->inactive()->create();

        $response = $this->actingAs(User::factory()->create())
            ->from(route('spreadsheets.show', $spreadsheet))
            ->post(route('spreadsheets.import', $spreadsheet));

        $response->assertRedirect(route('spreadsheets.show', $spreadsheet));
        Queue::assertPushed(ImportSpreadsheetJob::class, 1);
        Queue::assertPushed(ImportSpreadsheetJob::class, static fn (ImportSpreadsheetJob $job): bool => $job->spreadsheet->is($spreadsheet)
            && $job->trigger === ImportTriggerEnum::Manual);
    }

    public function test_run_all_now_queues_one_import_per_active_spreadsheet(): void
    {
        $active = Spreadsheet::factory()->count(2)->create();
        Spreadsheet::factory()->inactive()->create();

        $response = $this->actingAs(User::factory()->create())
            ->from(route('spreadsheets.index'))
            ->post(route('spreadsheets.import-all'));

        $response->assertRedirect(route('spreadsheets.index'));
        Queue::assertPushed(ImportSpreadsheetJob::class, 2);

        foreach ($active as $spreadsheet) {
            Queue::assertPushed(ImportSpreadsheetJob::class, static fn (ImportSpreadsheetJob $job): bool => $job->spreadsheet->is($spreadsheet));
        }
    }
}
