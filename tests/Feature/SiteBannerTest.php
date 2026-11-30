<?php

namespace Tests\Feature;

use App\Models\EmpowermentProgramme;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_until_the_office_chooses_the_default_bar_shows(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(config('church.banner.text'));
    }

    public function test_the_office_points_the_bar_at_an_event(): void
    {
        $event = Event::factory()->create(['title' => 'Royal Youth Convention']);
        $this->actingAs(User::factory()->staff('web')->create());

        $this->get(route('admin.content'))->assertOk()->assertSee('Top bar')->assertSee('Royal Youth Convention');

        $this->put(route('admin.banner.update'), ['enabled' => '1', 'source' => 'event', 'event_id' => $event->id, 'cta' => 'Book a seat'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->get(route('about'))->assertSee('Royal Youth Convention · '.$event->starts_at->format('D j M'))
            ->assertSee('Book a seat')->assertSee(route('events.show', $event));
    }

    public function test_the_bar_can_point_at_empowerment_registration(): void
    {
        $programme = EmpowermentProgramme::create(['slug' => 'youth-2027', 'title' => 'Youth Empowerment 2027', 'is_published' => true, 'max_choices' => 2, 'closes_on' => today()->addMonth()]);
        $this->actingAs(User::factory()->staff('web')->create());

        $this->put(route('admin.banner.update'), ['enabled' => '1', 'source' => 'empowerment', 'programme_id' => $programme->id])->assertSessionHasNoErrors();

        $this->get(route('home'))->assertSee('Youth Empowerment 2027: applications are open')->assertSee('Apply now')
            ->assertSee(route('empowerment.show', $programme));
    }

    public function test_the_office_turns_the_bar_off_and_on(): void
    {
        $this->actingAs(User::factory()->staff('web')->create());

        $this->put(route('admin.banner.update'), ['source' => 'custom'])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertDontSee('class="banner"', false);

        $this->put(route('admin.banner.update'), ['enabled' => '1', 'source' => 'custom', 'text' => 'Join our Sunday service', 'cta' => 'Plan your visit', 'url' => '/about'])
            ->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSee('Join our Sunday service')->assertSee('Plan your visit');
    }

    public function test_the_bar_hides_itself_when_the_event_is_over(): void
    {
        $event = Event::factory()->create(['title' => 'Harvest Night', 'starts_at' => now()->addDay()]);
        $this->actingAs(User::factory()->staff('web')->create());
        $this->put(route('admin.banner.update'), ['enabled' => '1', 'source' => 'event', 'event_id' => $event->id]);
        $this->get(route('home'))->assertSee('Harvest Night');

        $event->update(['starts_at' => now()->subDays(3), 'ends_at' => now()->subDays(3)->addHours(3)]);
        $this->get(route('home'))->assertDontSee('class="banner"', false);
    }

    public function test_a_choice_is_needed_for_each_kind(): void
    {
        $this->actingAs(User::factory()->staff('web')->create());

        $this->put(route('admin.banner.update'), ['enabled' => '1', 'source' => 'event'])->assertSessionHasErrors('event_id');
        $this->put(route('admin.banner.update'), ['enabled' => '1', 'source' => 'empowerment'])->assertSessionHasErrors('programme_id');
        $this->put(route('admin.banner.update'), ['enabled' => '1', 'source' => 'custom', 'text' => 'Hi', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
    }

    public function test_only_website_staff_change_the_bar(): void
    {
        $this->actingAs(User::factory()->staff('writer')->create());
        $this->put(route('admin.banner.update'), ['source' => 'custom'])->assertForbidden();
    }

    public function test_phones_get_an_events_button_and_give_moves_into_the_menu(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('head__events', false)
            ->assertSee('nav-mobile__give', false);
    }
}
