<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\ImportRun;
use App\Models\SheetTab;
use App\Models\Spreadsheet;
use App\Models\TableMapping;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpreadsheetControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string GOOGLE_ID = '1nh480FGtk2tHCjNRJfGZuxyOAHJRa8WbKalzPewojAs';

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('spreadsheets.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_index_lists_spreadsheets_with_their_latest_run_without_messages(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();
        SheetTab::factory()->for($spreadsheet)->create();
        ImportRun::factory()->for($spreadsheet)->failed()->create();
        $latestRun = ImportRun::factory()->for($spreadsheet)->create();

        $response = $this->actingAs(User::factory()->create())->get(route('spreadsheets.index'));

        $response->assertInertia(static fn (Assert $page) => $page
            ->component('spreadsheets/index')
            ->has('spreadsheets', 1)
            ->where('spreadsheets.0.sheet_tabs_count', 1)
            ->where('spreadsheets.0.latest_import_run.id', $latestRun->id)
            ->missing('spreadsheets.0.latest_import_run.messages'));
    }

    public function test_a_spreadsheet_can_be_created(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('spreadsheets.store'), [
            'name' => 'Kyiv Store',
            'google_spreadsheet_id' => self::GOOGLE_ID,
            'is_active' => '1',
        ]);

        $spreadsheet = Spreadsheet::sole();
        $response->assertSessionHasNoErrors()->assertRedirect(route('spreadsheets.show', $spreadsheet));
        $this->assertSame('Kyiv Store', $spreadsheet->name);
        $this->assertSame(self::GOOGLE_ID, $spreadsheet->google_spreadsheet_id);
        $this->assertTrue($spreadsheet->is_active);
    }

    public function test_a_full_sheet_url_is_rejected_as_the_spreadsheet_id(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('spreadsheets.store'), [
            'name' => 'Kyiv Store',
            'google_spreadsheet_id' => 'https://docs.google.com/spreadsheets/d/'.self::GOOGLE_ID.'/edit',
        ]);

        $response->assertInvalid([
            'google_spreadsheet_id' => 'Use the ID from the sheet URL (the part between /d/ and /edit), not the whole URL.',
        ]);
        $this->assertDatabaseEmpty('spreadsheets');
    }

    public function test_a_spreadsheet_cannot_be_added_twice(): void
    {
        Spreadsheet::factory()->create(['google_spreadsheet_id' => self::GOOGLE_ID]);

        $response = $this->actingAs(User::factory()->create())->post(route('spreadsheets.store'), [
            'name' => 'Kyiv Store again',
            'google_spreadsheet_id' => self::GOOGLE_ID,
        ]);

        $response->assertInvalid(['google_spreadsheet_id' => 'This spreadsheet has already been added.']);
    }

    public function test_show_renders_the_tabs_with_their_mappings_and_columns(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();
        $tableMapping = TableMapping::factory()
            ->for(SheetTab::factory()->for($spreadsheet))
            ->hasColumnMappings(2)
            ->create();

        $response = $this->actingAs(User::factory()->create())->get(route('spreadsheets.show', $spreadsheet));

        $response->assertInertia(static fn (Assert $page) => $page
            ->component('spreadsheets/show')
            ->where('spreadsheet.sheet_tabs.0.table_mappings.0.id', $tableMapping->id)
            ->has('spreadsheet.sheet_tabs.0.table_mappings.0.column_mappings', 2)
            ->has('recentRuns', 0));
    }

    public function test_the_edit_page_is_displayed(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('spreadsheets.edit', $spreadsheet));

        $response->assertInertia(static fn (Assert $page) => $page
            ->component('spreadsheets/edit')
            ->where('spreadsheet.id', $spreadsheet->id));
    }

    /**
     * An unchecked checkbox sends nothing, which must still switch the spreadsheet off.
     */
    #[TestWith([[], false])]
    #[TestWith([['is_active' => '1'], true])]
    public function test_a_spreadsheet_can_be_updated(array $activeField, bool $expectedActive): void
    {
        $spreadsheet = Spreadsheet::factory()->create(['is_active' => ! $expectedActive]);

        $response = $this->actingAs(User::factory()->create())->put(route('spreadsheets.update', $spreadsheet), [
            'name' => 'Renamed',
            'google_spreadsheet_id' => $spreadsheet->google_spreadsheet_id,
            ...$activeField,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('spreadsheets.show', $spreadsheet));
        $spreadsheet->refresh();
        $this->assertSame('Renamed', $spreadsheet->name);
        $this->assertSame($expectedActive, $spreadsheet->is_active);
    }

    public function test_a_spreadsheet_can_be_deleted(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();

        $response = $this->actingAs(User::factory()->create())->delete(route('spreadsheets.destroy', $spreadsheet));

        $response->assertRedirect(route('spreadsheets.index'));
        $this->assertModelMissing($spreadsheet);
    }
}
