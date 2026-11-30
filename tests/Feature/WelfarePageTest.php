<?php

namespace Tests\Feature;

use App\Mail\ReminderMail;
use App\Models\Fund;
use App\Models\Gift;
use App\Models\Member;
use App\Models\PageContent;
use App\Models\Testimony;
use App\Models\Unit;
use App\Models\User;
use App\Models\WelfareItem;
use App\Models\WelfareNeed;
use App\Models\WelfareProject;
use App\Models\WelfareResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WelfarePageTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;

    private Member $hod;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Fund::ensureDefaults();
        $this->unit = Unit::factory()->welfare()->create();
        $this->hod = Member::factory()->active()->create(['unit_id' => $this->unit->id]);
        $this->unit->update(['hod_member_id' => $this->hod->id]);
    }

    public function test_the_page_shows_every_section_and_is_in_the_menu(): void
    {
        WelfareNeed::create(['title' => 'Hospital bill after surgery', 'target' => 20_000_000, 'received_offline' => 5_000_000, 'status' => 'open']);
        WelfareItem::create(['name' => 'Rice', 'unit' => 'bags', 'needed' => 20, 'urgent' => true, 'is_active' => true]);
        WelfareItem::create(['name' => 'Hidden thing', 'is_active' => false]);
        WelfareProject::create(['title' => 'Christmas outreach', 'starts_on' => today()->addWeek(), 'status' => 'upcoming', 'is_published' => true]);

        $this->get(route('welfare'))->assertOk()
            ->assertSee('Bearing one another')
            ->assertSee('How we decide who gets help')
            ->assertSee('Sign in to ask')
            ->assertSee('Hospital bill after surgery')
            ->assertSee('₦50,000')
            ->assertSee('of ₦200,000')
            ->assertSee('20 bags still needed')
            ->assertDontSee('Hidden thing')
            ->assertSee('Christmas outreach')
            ->assertSee('Coming up')
            ->assertSee('Become a partner')
            ->assertSee('Offer to volunteer')
            ->assertSee('Send to welfare');

        $this->get(route('home'))->assertSee(route('welfare'));
        $this->get(route('sitemap'))->assertSee(route('welfare'));
    }

    public function test_staff_without_a_membership_are_not_sent_to_a_missing_page(): void
    {
        $this->actingAs(User::factory()->staff('office')->create())->get(route('welfare'))->assertOk()
            ->assertDontSee(route('account.welfare'))
            ->assertSee('Talk to us');
    }

    public function test_members_are_sent_to_their_account_to_ask_privately(): void
    {
        $member = Member::factory()->active()->create();

        $this->actingAs($member->user)->get(route('welfare'))->assertOk()
            ->assertSee('Ask for help')
            ->assertSee(route('account.welfare'))
            ->assertSee($member->phone);
    }

    public function test_promising_items_tells_the_hod_and_counts_towards_the_wishlist(): void
    {
        $rice = WelfareItem::create(['name' => 'Rice', 'unit' => 'bags', 'needed' => 20, 'is_active' => true]);

        $this->post(route('welfare.pledge'), ['_form' => 'pledge', 'welfare_item_id' => $rice->id, 'quantity' => 3, 'name' => 'Tolu Ade', 'phone' => '08031234567', 'email' => 'tolu@example.com'])
            ->assertRedirect(route('welfare').'#items');

        $pledge = WelfareResponse::sole();
        $this->assertSame(['pledge', 'new', 3], [$pledge->type, $pledge->status, $pledge->quantity]);
        Mail::assertSent(ReminderMail::class, fn ($m) => $m->hasTo($this->hod->user->email) && str_contains($m->render(), 'Tolu Ade promised 3 bags of rice'));
        // Promised items already come off what's still needed, so people don't all bring the same thing.
        $this->assertSame(3, $rice->promised());
        $this->assertSame(17, $rice->stillNeeded());

        // The HOD marks it received: it counts, and the giver is thanked.
        $this->actingAs($this->hod->user)->post(route('unit.welfare.respond', [$this->unit, $pledge]), ['status' => 'received'])->assertSessionHas('status');
        $this->assertSame([3, 0, 17], [$rice->received(), $rice->promised(), $rice->stillNeeded()]);
        Mail::assertSent(ReminderMail::class, fn ($m) => $m->hasTo('tolu@example.com'));
    }

    public function test_partner_volunteer_and_message_forms(): void
    {
        $this->post(route('welfare.partner'), ['gives' => 'money', 'amount' => 10000, 'name' => 'Bola', 'phone' => '0803'])->assertSessionHasNoErrors();
        $this->post(route('welfare.volunteer'), ['areas' => ['Hospital and home visits'], 'days' => ['saturdays'], 'name' => 'Chidi', 'phone' => '0805'])->assertSessionHasNoErrors();
        $this->post(route('welfare.message'), ['message' => 'Thank you for the visit.', 'name' => 'Dupe', 'phone' => '0807'])->assertSessionHasNoErrors();

        $this->assertSame(1_000_000, WelfareResponse::firstWhere('type', 'partner')->amount);
        $this->assertSame(['Hospital and home visits'], WelfareResponse::firstWhere('type', 'volunteer')->areas);
        $this->assertSame(3, WelfareResponse::count());

        // Wrong answers come back in the form's own error bag; bots are quietly dropped.
        $this->post(route('welfare.volunteer'), ['areas' => ['Juggling'], 'name' => 'X', 'phone' => '1'])->assertSessionHasErrors('areas.0', null, 'volunteer');
        $this->post(route('welfare.message'), ['message' => 'Buy now', 'name' => 'Bot', 'phone' => '1', 'website' => 'spam.example'])->assertRedirect();
        $this->assertSame(3, WelfareResponse::count());
    }

    public function test_giving_to_a_need_links_the_gift_to_it(): void
    {
        config(['services.paystack.secret_key' => 'sk_test']);
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/g']])]);
        $fund = Fund::where('name', 'like', '%welfare%')->firstOrFail();
        $need = WelfareNeed::create(['title' => 'School fees', 'target' => 10_000_000, 'status' => 'open']);

        $this->get(route('welfare'))->assertSee(e(route('give', ['fund' => $fund->id, 'need' => $need->id])), false);
        // Only the welfare fund is offered for a need, and a gift sent with another fund still goes to welfare.
        $building = Fund::firstWhere('name', 'Building fund');
        $this->get(route('give', ['fund' => $fund->id, 'need' => $need->id]))->assertSee('GIVING TO A WELFARE NEED')->assertSee('School fees')
            ->assertSee('Your gift goes to')->assertDontSee('value="'.$building->id.'"', false);
        $this->get(route('give', ['need' => 999]))->assertDontSee('GIVING TO A WELFARE NEED')->assertSee('Building fund');

        $this->post(route('give.store'), ['amount' => '5000', 'fund' => $building->id, 'need' => $need->id, 'email' => 'a@b.com'])->assertRedirect('https://checkout.paystack.com/g');
        $gift = Gift::sole();
        $this->assertSame([$need->id, $fund->id], [$gift->welfare_need_id, $gift->fund_id]);
        $gift->forceFill(['status' => Gift::PAID])->save();
        $this->assertSame(500_000, $need->raised());

        $need->update(['status' => 'met']);
        $this->post(route('give.store'), ['amount' => '5000', 'fund' => $fund->id, 'need' => $need->id, 'email' => 'a@b.com'])->assertSessionHasErrors('need');
    }

    public function test_only_welfare_shared_testimonies_and_real_numbers_show(): void
    {
        $this->get(route('welfare'))->assertDontSee('IMPACT &amp; TESTIMONIES', false);

        $member = Member::factory()->active()->create();
        Testimony::forceCreate(['member_id' => $member->id, 'title' => 'The welfare team stood with us', 'body' => 'When I lost my job the welfare unit helped with rent.', 'category' => 'welfare', 'status' => 'published', 'share_publicly' => true, 'published_at' => now()]);
        Testimony::forceCreate(['member_id' => $member->id, 'title' => 'Kept private', 'body' => 'Only for the church.', 'category' => 'welfare', 'status' => 'published', 'share_publicly' => false, 'published_at' => now()]);
        WelfareResponse::forceCreate(['type' => 'volunteer', 'name' => 'A', 'phone' => '1', 'status' => 'approved']);

        $this->get(route('welfare'))->assertSee('The welfare team stood with us')->assertDontSee('Kept private')->assertSee('volunteers serving this year');
    }

    public function test_the_hod_manages_the_page_and_others_cannot(): void
    {
        $this->actingAs($this->hod->user);
        $this->get(route('unit.welfare.page', $this->unit))->assertOk()->assertSee('Add a need');
        foreach (['items', 'projects', 'words'] as $tab) {
            $this->get(route('unit.welfare.page', [$this->unit, 'tab' => $tab]))->assertOk();
        }
        $this->get(route('unit.welfare.responses', $this->unit))->assertOk();

        $this->post(route('unit.welfare.needs.store', $this->unit), ['title' => 'Rent for a family', 'target' => 300000, 'received_offline' => 50000, 'status' => 'open'])->assertSessionHasNoErrors();
        $this->assertSame(5_000_000, WelfareNeed::sole()->raised());
        $this->post(route('unit.welfare.items.store', $this->unit), ['name' => 'Toiletries', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post(route('unit.welfare.projects.store', $this->unit), ['title' => 'Back to school drive', 'status' => 'ongoing', 'is_published' => 1])->assertSessionHasNoErrors();

        $this->put(route('unit.welfare.page.words', $this->unit), [
            'headline' => 'We care', 'help_title' => ['Food', ''], 'help_text' => ['Food packs', ''], 'volunteer_areas' => "Driving\nCooking\n", 'contact_phone' => '0803 000 0000',
        ])->assertSessionHasNoErrors()->assertRedirect(route('unit.welfare.page', [$this->unit, 'tab' => 'words']));
        $this->assertSame([['Food', 'Food packs']], PageContent::for('welfare')['how_we_help']);
        $this->assertSame(['Driving', 'Cooking'], PageContent::for('welfare')['volunteer_areas']);

        $this->get(route('welfare'))->assertSee('We care')->assertSee('Rent for a family')->assertSee('Toiletries')->assertSee('Back to school drive')->assertSee('Call 0803 000 0000');

        $outsider = Member::factory()->active()->create();
        $this->actingAs($outsider->user)->get(route('unit.welfare.page', $this->unit))->assertForbidden();
        $this->actingAs($outsider->user)->post(route('unit.welfare.needs.store', $this->unit), ['title' => 'x', 'status' => 'open'])->assertForbidden();
    }

    public function test_a_need_people_gave_to_is_closed_rather_than_removed(): void
    {
        $need = WelfareNeed::create(['title' => 'Surgery for a young father', 'status' => 'open']);
        Gift::forceCreate(['fund_id' => Fund::first()->id, 'welfare_need_id' => $need->id, 'code' => 'G1', 'name' => 'A', 'email' => 'a@b.com', 'amount' => 100000, 'method' => 'online', 'status' => Gift::PAID, 'given_on' => today()]);

        $this->actingAs($this->hod->user)->delete(route('unit.welfare.needs.destroy', [$this->unit, $need]));

        $this->assertSame('closed', $need->fresh()->status);
        $this->get(route('welfare'))->assertDontSee('Surgery for a young father');
    }
}
