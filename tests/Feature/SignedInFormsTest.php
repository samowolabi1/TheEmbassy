<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Member;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SignedInFormsTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_members_do_not_retype_their_details(): void
    {
        $member = Member::factory()->active()->create(['name' => 'Ada Obi', 'phone' => '0803 111 2222']);
        $event = Event::factory()->create(['starts_at' => now()->addWeek(), 'is_published' => true]);
        TicketType::factory()->create(['event_id' => $event->id, 'price' => 0]);

        $this->actingAs($member->user);
        foreach ([route('events.show', $event), route('contact'), route('notices.create')] as $url) {
            $this->get($url)->assertOk()->assertSee('value="'.$member->user->email.'"', false)->assertSee('value="Ada Obi"', false);
        }
        $this->get(route('events.show', $event))->assertSee('value="0803 111 2222"', false);

        // Visitors get empty boxes.
        auth()->logout();
        $this->get(route('contact'))->assertDontSee('value="Ada Obi"', false);
    }
}
