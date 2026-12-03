<?php

namespace Tests\Feature;

use App\Mail\ReminderMail;
use App\Models\ChurchNeed;
use App\Models\ChurchNeedPledge;
use App\Models\Fund;
use App\Models\Gift;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ChurchNeedTest extends TestCase
{
    use RefreshDatabase;

    private Fund $building;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Fund::ensureDefaults();
        $this->building = Fund::firstWhere('name', 'Building fund');
        config(['services.paystack.secret_key' => 'sk_test']);
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/g']])]);
    }

    private function need(array $attributes = []): ChurchNeed
    {
        return ChurchNeed::create(['title' => 'Plastic chairs', 'fund_id' => $this->building->id, 'target' => 50_000_000, 'received_offline' => 10_000_000, 'accepts_items' => true, 'quantity' => 100, 'unit' => 'chairs', 'status' => 'open', ...$attributes]);
    }

    public function test_the_give_page_lists_the_church_needs(): void
    {
        $this->need();
        $this->need(['title' => 'Roof repairs', 'status' => 'met', 'accepts_items' => false]);
        $this->need(['title' => 'Old idea', 'status' => 'closed']);

        $this->get(route('give'))->assertOk()
            ->assertSee('CHURCH NEEDS')->assertSee('Plastic chairs')->assertSee('₦100,000')->assertSee('of ₦500,000')->assertSee('100 chairs still needed')
            ->assertSee('Give to this')->assertSee('I can provide it')
            ->assertSee('Roof repairs')->assertSee('Met, thank you')
            ->assertDontSee('Old idea');
    }

    public function test_giving_to_a_need_goes_to_its_fund_and_counts_towards_it(): void
    {
        $need = $this->need();
        $welfare = Fund::where('name', 'like', '%welfare%')->first();

        $this->get(route('give', ['church_need' => $need->id]))->assertSee('GIVING TO A CHURCH NEED')->assertSee('Your gift goes to')
            ->assertSee('name="church_need" value="'.$need->id.'"', false);

        // Whatever fund comes with it, the gift goes to the need's fund.
        $this->post(route('give.store'), ['amount' => '20000', 'fund' => $welfare->id, 'church_need' => $need->id, 'email' => 'a@b.com'])->assertRedirect('https://checkout.paystack.com/g');
        $gift = Gift::sole();
        $this->assertSame([$need->id, $this->building->id], [$gift->church_need_id, $gift->fund_id]);
        $gift->forceFill(['status' => Gift::PAID])->save();
        $this->assertSame(12_000_000, $need->raised());

        $need->update(['status' => 'met']);
        $this->post(route('give.store'), ['amount' => '5000', 'fund' => $this->building->id, 'church_need' => $need->id, 'email' => 'a@b.com'])->assertSessionHasErrors('church_need');

        // A need whose fund is by transfer only isn't taken online.
        $transfer = Fund::where('online', false)->first();
        $other = $this->need(['title' => 'Generator', 'fund_id' => $transfer->id]);
        $this->get(route('give'))->assertSee('bank transfer</a>: put "Generator"', false);
        $this->post(route('give.store'), ['amount' => '5000', 'fund' => $this->building->id, 'church_need' => $other->id, 'email' => 'a@b.com'])->assertSessionHasErrors('church_need');
    }

    public function test_someone_offers_the_item_and_is_thanked_when_it_arrives(): void
    {
        $need = $this->need();
        $finance = User::factory()->staff('finance')->create();
        $office = User::factory()->staff('secretary')->create();

        $this->post(route('give.provide', $need), ['quantity' => 20, 'name' => 'Tolu Ade', 'phone' => '0803', 'email' => 'tolu@example.com', 'message' => 'Next Sunday'])
            ->assertRedirect(route('give').'#church-needs');
        $pledge = ChurchNeedPledge::sole();
        $this->assertSame(80, $need->itemsStillNeeded());
        Mail::assertSent(ReminderMail::class, fn ($m) => $m->hasTo($finance->email) && str_contains($m->render(), 'Tolu Ade will provide 20 chairs'));
        Mail::assertNotSent(ReminderMail::class, fn ($m) => $m->hasTo($office->email));

        // Errors come back in their own bag; bots are dropped; needs not taking items refuse.
        $this->post(route('give.provide', $need), ['name' => 'X'])->assertSessionHasErrors('phone', null, 'provide');
        $this->post(route('give.provide', $need), ['name' => 'Bot', 'phone' => '1', 'website' => 'spam'])->assertRedirect();
        $this->assertSame(1, ChurchNeedPledge::count());
        $this->post(route('give.provide', $this->need(['title' => 'Generator', 'accepts_items' => false])), ['name' => 'A', 'phone' => '1'])->assertNotFound();

        $this->actingAs($finance)->post(route('admin.church-needs.pledge', $pledge), ['status' => 'received'])->assertSessionHas('status');
        $this->assertSame([20, 0], [$need->itemsReceived(), $need->itemsPromised()]);
        Mail::assertSent(ReminderMail::class, fn ($m) => $m->hasTo('tolu@example.com') && str_contains($m->render(), 'has arrived'));
    }

    public function test_finance_staff_run_the_list_and_others_cannot(): void
    {
        $finance = User::factory()->staff('finance')->create();
        $this->actingAs($finance)->get(route('admin.church-needs.index'))->assertOk()->assertSee('Add a need');
        $this->post(route('admin.church-needs.store'), ['title' => 'Drum set', 'fund_id' => $this->building->id, 'target' => 400000, 'status' => 'open', 'accepts_items' => 1, 'quantity' => 1, 'unit' => 'set'])->assertSessionHasNoErrors();
        $need = ChurchNeed::sole();
        $this->assertSame([40_000_000, true], [$need->target, $need->accepts_items]);
        $this->get(route('give'))->assertSee('Drum set');

        // A need people gave to is closed, not deleted.
        Gift::forceCreate(['fund_id' => $this->building->id, 'church_need_id' => $need->id, 'code' => 'G1', 'name' => 'A', 'email' => 'a@b.com', 'amount' => 100000, 'method' => 'online', 'status' => Gift::PAID, 'given_on' => today()]);
        $this->delete(route('admin.church-needs.destroy', $need));
        $this->assertSame('closed', $need->fresh()->status);

        $this->actingAs(User::factory()->staff('secretary')->create())->get(route('admin.church-needs.index'))->assertForbidden();
        $this->actingAs(Member::factory()->active()->create()->user)->get(route('admin.church-needs.index'))->assertForbidden();
    }
}
