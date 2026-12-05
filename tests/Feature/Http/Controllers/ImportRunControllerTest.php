<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\ImportRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ImportRunControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('import-runs.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_index_lists_runs_newest_first_without_their_messages(): void
    {
        $olderRun = ImportRun::factory()->failed()->create();
        $newerRun = ImportRun::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('import-runs.index'));

        $response->assertInertia(static fn (Assert $page) => $page
            ->component('import-runs/index')
            ->where('importRuns.data.0.id', $newerRun->id)
            ->where('importRuns.data.1.id', $olderRun->id)
            ->where('importRuns.data.1.spreadsheet.name', $olderRun->spreadsheet->name)
            ->missing('importRuns.data.1.messages'));
    }

    public function test_show_includes_the_messages(): void
    {
        $run = ImportRun::factory()->failed('The tab does not exist in the spreadsheet.')->create();

        $response = $this->actingAs(User::factory()->create())->get(route('import-runs.show', $run));

        $response->assertInertia(static fn (Assert $page) => $page
            ->component('import-runs/show')
            ->where('importRun.messages.0.message', 'The tab does not exist in the spreadsheet.'));
    }
}
