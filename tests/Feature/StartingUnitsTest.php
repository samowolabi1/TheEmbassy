<?php

namespace Tests\Feature;

use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartingUnitsTest extends TestCase
{
    use RefreshDatabase;

    private function runUpdate(): void
    {
        (require database_path('migrations/2026_12_21_090000_add_protocol_sunday_school_and_training_units.php'))->up();
    }

    public function test_a_church_already_set_up_gets_the_new_units_once(): void
    {
        Unit::factory()->create(['name' => 'Choir']);
        Unit::factory()->create(['name' => 'sunday School']);

        $this->runUpdate();
        $this->runUpdate();

        $this->assertSame(['Choir', 'Protocol', 'Training', 'sunday School'], Unit::orderBy('name')->pluck('name')->sort(SORT_STRING)->values()->all());
        $this->assertSame('general', Unit::firstWhere('name', 'Training')->kind);
    }

    public function test_a_new_install_gets_them_from_seeding_instead(): void
    {
        $this->runUpdate();
        $this->assertSame(0, Unit::count());

        $this->seed();
        $this->assertTrue(Unit::whereIn('name', ['Protocol', 'Sunday school', 'Training'])->count() === 3);
    }

    public function test_the_about_page_and_join_form_list_them(): void
    {
        $this->seed();

        $this->get(route('about'))->assertSee('Protocol')->assertSee('Sunday school')->assertSee('believers&#039; and baptismal classes', false);
        $this->get(route('join'))->assertSee('Protocol')->assertSee('Sunday school')->assertSee('Training');
    }
}
