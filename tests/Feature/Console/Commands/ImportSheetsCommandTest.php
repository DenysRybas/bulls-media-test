<?php

namespace Tests\Feature\Console\Commands;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTriggerEnum;
use App\Models\ImportRun;
use App\Models\SheetTab;
use App\Models\Spreadsheet;
use App\Services\Sheets\SheetsClient;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\Fakes\FakeSheetsClient;
use Tests\TestCase;

/**
 * Spreadsheets without tabs import successfully without touching Google or running DDL.
 * A spreadsheet with a tab is unknown to the empty fake client, so its import fails.
 */
class ImportSheetsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(SheetsClient::class, new FakeSheetsClient);
    }

    public function test_imports_every_active_spreadsheet_and_skips_inactive_ones(): void
    {
        [$kyiv, $lviv] = Spreadsheet::factory()->count(2)->create();
        $inactive = Spreadsheet::factory()->inactive()->create();

        $this->artisan('sheets:import')->assertSuccessful();

        $this->assertSame(
            [[$kyiv->id, ImportTriggerEnum::Cli, ImportStatusEnum::Succeeded], [$lviv->id, ImportTriggerEnum::Cli, ImportStatusEnum::Succeeded]],
            ImportRun::orderBy('id')->get()->map(static fn (ImportRun $run) => [$run->spreadsheet_id, $run->trigger, $run->status])->all(),
        );
        $this->assertFalse($inactive->importRuns()->exists());
    }

    public function test_spreadsheet_option_imports_only_that_spreadsheet_even_if_inactive(): void
    {
        Spreadsheet::factory()->create();
        $inactive = Spreadsheet::factory()->inactive()->create();

        $this->artisan('sheets:import', ['--spreadsheet' => $inactive->id])->assertSuccessful();

        $this->assertSame([$inactive->id], ImportRun::pluck('spreadsheet_id')->all());
    }

    public function test_fails_for_an_unknown_spreadsheet(): void
    {
        $this->artisan('sheets:import', ['--spreadsheet' => 999])
            ->expectsOutputToContain('Spreadsheet [999] does not exist.')
            ->assertFailed();

        $this->assertSame(0, ImportRun::count());
    }

    public function test_fails_when_any_import_fails_but_still_imports_the_rest(): void
    {
        SheetTab::factory()->create();
        Spreadsheet::factory()->create();

        $this->artisan('sheets:import')->assertFailed();

        $this->assertSame(
            [ImportStatusEnum::Failed, ImportStatusEnum::Succeeded],
            ImportRun::orderBy('id')->pluck('status')->all(),
        );
    }

    public function test_reports_an_unexpected_error_and_still_imports_the_rest(): void
    {
        $this->app->instance(SheetsClient::class, new class extends FakeSheetsClient
        {
            public function getTabValues(string $spreadsheetId, array $tabNames): array
            {
                throw new RuntimeException('Unexpected failure.');
            }
        });
        Exceptions::fake();
        SheetTab::factory()->create();
        Spreadsheet::factory()->create();

        $this->artisan('sheets:import')
            ->expectsOutputToContain('failed: Unexpected failure.')
            ->assertFailed();

        $this->assertSame(
            [ImportStatusEnum::Failed, ImportStatusEnum::Succeeded],
            ImportRun::orderBy('id')->pluck('status')->all(),
        );
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_scheduled_option_records_the_schedule_trigger(): void
    {
        Spreadsheet::factory()->create();

        $this->artisan('sheets:import', ['--scheduled' => true])->assertSuccessful();

        $this->assertSame(ImportTriggerEnum::Schedule, ImportRun::sole()->trigger);
    }

    public function test_is_scheduled_daily_at_two_without_overlapping(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(static fn (Event $event) => str_contains($event->command, 'sheets:import --scheduled'));

        $this->assertCount(1, $events);
        $this->assertSame('0 2 * * *', $events->first()->expression);
        $this->assertTrue($events->first()->withoutOverlapping);
    }
}
