<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Service;
use App\Models\ServiceSetup;
use App\Models\Setting;
use App\Models\StreamDestination;
use App\Models\Unit;
use App\Models\YouTubeConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The media team streams some services with OBS and some with StreamYard.
 */
class StreamYardTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;

    private Member $hod;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();

        config(['services.google' => ['client_id' => 'client-123', 'client_secret' => 'secret-456'], 'church.youtube' => ['days_ahead' => 7, 'privacy' => 'public']]);
        $this->unit = Unit::factory()->media()->create();
        $this->hod = Member::factory()->active()->create(['unit_id' => $this->unit->id]);
        $this->unit->update(['hod_member_id' => $this->hod->id]);
    }

    private function connection(): YouTubeConnection
    {
        return YouTubeConnection::create([
            'channel_id' => 'UC123', 'channel_title' => 'Royal Tribe TV', 'access_token' => 'ya29.access', 'refresh_token' => '1//refresh',
            'expires_at' => now()->addHour(), 'stream_id' => 'stream-1',
        ]);
    }

    private function service(array $overrides = []): Service
    {
        return Service::create(['held_on' => today()->addDays(2), 'starts_at' => today()->addDays(2)->setTime(18, 0), 'kind' => 'midweek', 'online_checkin' => true, ...$overrides]);
    }

    public function test_services_stream_with_obs_unless_the_team_chooses_streamyard(): void
    {
        $service = $this->service();
        StreamDestination::create(['platform' => 'youtube', 'label' => 'YouTube', 'server_url' => 'rtmp://a.rtmp.youtube.com/live2', 'stream_key' => 'abcd-1234', 'is_active' => true]);
        $this->actingAs($this->hod->user);

        $this->get(route('unit.setup.show', [$this->unit, $service]))->assertOk()->assertSee('Streaming with')->assertSee('YouTube video ID')->assertSee('>key</a>', false);
        $this->assertSame('obs', ServiceSetup::sole()->stream_tool);

        $this->put(route('unit.setup.tool', [$this->unit, $service]), ['stream_tool' => 'streamyard'])->assertSessionHasNoErrors();
        $this->assertTrue(ServiceSetup::sole()->usesStreamYard());

        $this->get(route('unit.setup.show', [$this->unit, $service]))->assertSee('StreamYard&#039;s YouTube link', false)->assertDontSee('>key</a>', false);
        $this->get(route('unit.setup.index', $this->unit))->assertSee('StreamYard');
    }

    public function test_streamyards_youtube_link_goes_live_on_the_website(): void
    {
        $service = $this->service(['held_on' => today(), 'starts_at' => now()->subMinutes(5)]);
        $this->actingAs($this->hod->user);
        $this->get(route('unit.setup.show', [$this->unit, $service]));
        $this->put(route('unit.setup.tool', [$this->unit, $service]), ['stream_tool' => 'streamyard']);

        $this->put(route('unit.setup.update', [$this->unit, $service]), ['youtube_video_id' => 'https://youtube.com/live/AbCdEfGhIjK?feature=share'])->assertSessionHasNoErrors();
        $this->assertSame('AbCdEfGhIjK', ServiceSetup::sole()->youtube_video_id);

        $this->post(route('unit.setup.live', [$this->unit, $service]))->assertSessionHasNoErrors();
        Setting::applyToConfig();
        $this->get(route('watch'))->assertSee('embed/AbCdEfGhIjK', false);
    }

    public function test_the_app_makes_no_youtube_broadcast_for_streamyard_services(): void
    {
        Http::fake(['*' => Http::response(['id' => 'Bcast123456', 'status' => ['lifeCycleStatus' => 'created']])]);
        $this->connection();
        $service = $this->service();
        ServiceSetup::forService($service)->forceFill(['stream_tool' => 'streamyard'])->save();

        $this->artisan('youtube:sync')->expectsOutput('Created 0 YouTube broadcasts, checked 0, 0 problems.');
        Http::assertNothingSent();
    }

    public function test_switching_to_streamyard_removes_the_apps_broadcast(): void
    {
        Http::fake(['www.googleapis.com/youtube/v3/liveBroadcasts*' => Http::response([], 204)]);
        $this->connection();
        $service = $this->service();
        ServiceSetup::forService($service)->forceFill(['youtube_video_id' => 'Bcast123456', 'youtube_managed' => true, 'youtube_status' => 'ready'])->save();

        $this->actingAs($this->hod->user)->put(route('unit.setup.tool', [$this->unit, $service]), ['stream_tool' => 'streamyard'])->assertSessionHasNoErrors();

        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'DELETE' && str_contains($r->url(), 'id=Bcast123456'));
        $setup = ServiceSetup::sole();
        $this->assertTrue($setup->usesStreamYard());
        $this->assertFalse($setup->youtube_managed);
        $this->assertNull($setup->youtube_video_id);
    }

    public function test_the_tool_cant_change_while_live_and_only_leaders_change_it(): void
    {
        $service = $this->service();
        ServiceSetup::forService($service)->forceFill(['youtube_video_id' => 'AbCdEfGhIjK'])->save();
        ServiceSetup::sole()->goLive();

        $this->actingAs($this->hod->user)->put(route('unit.setup.tool', [$this->unit, $service]), ['stream_tool' => 'streamyard'])->assertSessionHasErrors('youtube');
        $this->assertSame('obs', ServiceSetup::sole()->stream_tool);

        $member = Member::factory()->active()->create(['unit_id' => $this->unit->id]);
        $this->actingAs($member->user)->put(route('unit.setup.tool', [$this->unit, $service]), ['stream_tool' => 'streamyard'])->assertForbidden();
    }
}
