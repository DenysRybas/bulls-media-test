<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\SheetTab;
use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SheetTabControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();

        $response = $this->post(route('spreadsheets.sheet-tabs.store', $spreadsheet), ['tab_name' => 'Sales', 'header_row' => 1]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseEmpty('sheet_tabs');
    }

    public function test_a_tab_can_be_added(): void
    {
        $spreadsheet = Spreadsheet::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('spreadsheets.sheet-tabs.store', $spreadsheet), [
            'tab_name' => 'Sales',
            'header_row' => 2,
            'is_active' => '1',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('spreadsheets.show', $spreadsheet));
        $sheetTab = SheetTab::sole();
        $this->assertSame($spreadsheet->id, $sheetTab->spreadsheet_id);
        $this->assertSame('Sales', $sheetTab->tab_name);
        $this->assertSame(2, $sheetTab->header_row);
        $this->assertTrue($sheetTab->is_active);
    }

    public function test_a_tab_name_is_unique_within_its_spreadsheet(): void
    {
        $sheetTab = SheetTab::factory()->create(['tab_name' => 'Sales']);

        $response = $this->actingAs(User::factory()->create())->post(route('spreadsheets.sheet-tabs.store', $sheetTab->spreadsheet_id), [
            'tab_name' => 'Sales',
            'header_row' => 1,
        ]);

        $response->assertInvalid(['tab_name' => 'This tab has already been added to the spreadsheet.']);
    }

    public function test_another_spreadsheet_may_have_a_tab_with_the_same_name(): void
    {
        SheetTab::factory()->create(['tab_name' => 'Sales']);
        $spreadsheet = Spreadsheet::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('spreadsheets.sheet-tabs.store', $spreadsheet), [
            'tab_name' => 'Sales',
            'header_row' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(1, $spreadsheet->sheetTabs()->count());
    }

    public function test_a_tab_can_be_updated_keeping_its_name(): void
    {
        $sheetTab = SheetTab::factory()->create(['tab_name' => 'Sales', 'header_row' => 1]);

        $response = $this->actingAs(User::factory()->create())->put(route('sheet-tabs.update', $sheetTab), [
            'tab_name' => 'Sales',
            'header_row' => 3,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('spreadsheets.show', $sheetTab->spreadsheet_id));
        $sheetTab->refresh();
        $this->assertSame(3, $sheetTab->header_row);
        $this->assertFalse($sheetTab->is_active);
    }

    public function test_a_tab_can_be_deleted(): void
    {
        $sheetTab = SheetTab::factory()->create();

        $response = $this->actingAs(User::factory()->create())->delete(route('sheet-tabs.destroy', $sheetTab));

        $response->assertRedirect(route('spreadsheets.show', $sheetTab->spreadsheet_id));
        $this->assertModelMissing($sheetTab);
    }
}
