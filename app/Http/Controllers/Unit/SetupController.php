<?php

namespace App\Http\Controllers\Unit;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\ServiceSetup;
use App\Models\SetupTask;
use App\Models\StreamDestination;
use App\Models\Unit;
use App\Models\YouTubeConnection;
use App\Services\YouTube\YouTubeClient;
use App\Services\YouTube\YouTubeException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Getting each service ready: the media unit's checklist, the stream's title and description,
 * the stream keys for the streaming software, and going live on the Watch page.
 *
 * The streaming itself runs in OBS, vMix or a hardware encoder: browsers can't send RTMP, so the
 * app keeps the keys and settings the encoder needs and switches the website's player on and off.
 */
class SetupController extends Controller
{
    public function index(Unit $unit): View
    {
        return view('unit.media.setup-index', [
            'unit' => $unit,
            'services' => Service::where('held_on', '>=', today()->subDay()->startOfDay())->orderBy('held_on')->orderBy('starts_at')->take(8)->get()
                ->each(fn (Service $s) => $s->setRelation('setup', ServiceSetup::withCount(['tasks', 'tasks as done_count' => fn ($q) => $q->whereNotNull('done_at')])->firstWhere('service_id', $s->id))),
            'destinations' => StreamDestination::orderBy('platform')->get(),
            'canLead' => Gate::allows('lead-media', $unit),
            'live' => ServiceSetup::whereNotNull('went_live_at')->whereNull('ended_at')->with('service')->first(),
            'youtube' => YouTubeConnection::current(),
            'youtubeReady' => app(YouTubeClient::class)->configured(),
        ]);
    }

    /**
     * Opening a service's setup the first time copies in the unit's checklist.
     */
    public function show(Unit $unit, Service $service): View
    {
        $setup = ServiceSetup::forService($service);

        return view('unit.media.setup', [
            'unit' => $unit,
            'service' => $service,
            'setup' => $setup->load('tasks.member', 'tasks.doer'),
            'members' => $unit->members()->active()->orderBy('name')->get(['id', 'name']),
            'canLead' => Gate::allows('lead-media', $unit),
            'destinations' => StreamDestination::where('is_active', true)->get(),
            'duties' => $unit->duties()->with('member')->where('service_id', $service->id)->get(),
            'youtube' => YouTubeConnection::current(),
        ]);
    }

    public function update(Request $request, Unit $unit, Service $service): RedirectResponse
    {
        $setup = ServiceSetup::where('service_id', $service->id)->firstOrFail();
        // A whole YouTube link (what StreamYard gives you) works as well as the bare video ID.
        if ($request->filled('youtube_video_id') && ($id = GalleryItem::youtubeId((string) $request->input('youtube_video_id')))) {
            $request->merge(['youtube_video_id' => $id]);
        }
        $data = $request->validate([
            'stream_title' => ['nullable', 'string', 'max:100'],
            'stream_description' => ['nullable', 'string', 'max:5000'],
            'youtube_video_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{6,20}$/'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], ['youtube_video_id.regex' => 'Paste the YouTube link (e.g. https://youtube.com/live/…) or just the video ID.']);
        if ($setup->youtube_managed) {
            unset($data['youtube_video_id']); // the app's own broadcast
        }
        $setup->update($data);

        return back()->with('status', 'Saved.');
    }

    /**
     * Choose what streams this service. Moving to StreamYard removes the broadcast the app made
     * on YouTube (StreamYard makes its own), so the channel doesn't end up with two.
     */
    public function tool(Request $request, Unit $unit, Service $service, YouTubeClient $youtube): RedirectResponse
    {
        $setup = ServiceSetup::where('service_id', $service->id)->firstOrFail();
        $data = $request->validate(['stream_tool' => ['required', Rule::in(array_keys(ServiceSetup::TOOLS))]]);

        if ($data['stream_tool'] === $setup->stream_tool) {
            return back();
        }
        if ($setup->isLive()) {
            return back()->withErrors(['youtube' => 'This service is live. End the stream before changing the streaming tool.']);
        }

        $note = '';
        if ($data['stream_tool'] === 'streamyard' && $setup->youtube_managed) {
            if ($setup->youtube_status === 'live') {
                return back()->withErrors(['youtube' => 'The broadcast is live. Stop the stream in the encoder first.']);
            }
            $connection = YouTubeConnection::current();
            try {
                if ($connection && $connection->isWorking()) {
                    $youtube->deleteBroadcast($connection, $setup);
                } else {
                    $note = ' The broadcast the app made is still on YouTube: delete it in YouTube Studio.';
                }
            } catch (YouTubeException $e) {
                return back()->withErrors(['youtube' => 'Couldn\'t remove the app\'s YouTube broadcast: '.$e->getMessage()]);
            }
            $setup->forceFill(['youtube_video_id' => null, 'youtube_managed' => false, 'youtube_status' => null, 'youtube_error' => null]);
        }

        $setup->forceFill(['stream_tool' => $data['stream_tool']])->save();

        return back()->with('status', $data['stream_tool'] === 'streamyard'
            ? 'This service streams with StreamYard. Paste StreamYard\'s YouTube link below, then go live on the website.'.$note
            : 'This service streams with OBS.'.($youtube->configured() && YouTubeConnection::current() ? ' The app will make its YouTube broadcast, or create it now below.' : ''));
    }

    public function addTask(Request $request, Unit $unit, Service $service): RedirectResponse
    {
        $setup = ServiceSetup::where('service_id', $service->id)->firstOrFail();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'member_id' => ['nullable', Rule::exists('member_unit', 'member_id')->where('unit_id', $unit->id)],
        ]);
        $setup->tasks()->create([...$data, 'sort' => $setup->tasks()->max('sort') + 1]);

        return back()->with('status', 'Task added.');
    }

    public function assignTask(Request $request, Unit $unit, SetupTask $task): RedirectResponse
    {
        $data = $request->validate(['member_id' => ['nullable', Rule::exists('member_unit', 'member_id')->where('unit_id', $unit->id)]]);
        $task->update($data);

        return back();
    }

    /**
     * Anyone on the team ticks tasks off (or back on).
     */
    public function toggleTask(Request $request, Unit $unit, SetupTask $task): RedirectResponse
    {
        $task->forceFill($task->done_at ? ['done_at' => null, 'done_by' => null] : ['done_at' => now(), 'done_by' => $request->user()->id])->save();

        return back();
    }

    /**
     * Show the stream on the Watch page, marked as live.
     */
    public function goLive(Request $request, Unit $unit, Service $service): RedirectResponse
    {
        $setup = ServiceSetup::where('service_id', $service->id)->firstOrFail();
        if (! $setup->youtube_video_id) {
            return back()->withErrors(['youtube_video_id' => 'Add the YouTube video ID for this stream first.']);
        }

        $setup->goLive();

        return back()->with('status', 'Live: the Watch page is showing the stream.');
    }

    public function endLive(Unit $unit, Service $service): RedirectResponse
    {
        $setup = ServiceSetup::where('service_id', $service->id)->firstOrFail();
        $setup->endLive();

        return back()->with('status', 'Stream ended. The Watch page now shows it as a replay.');
    }

    /**
     * The checklist new service setups start from.
     */
    public function checklist(Request $request, Unit $unit): RedirectResponse
    {
        $unit->update($request->validate(['checklist' => ['nullable', 'string', 'max:5000']]));

        return back()->with('status', 'Checklist saved. New service setups will start from it.');
    }

    public function storeDestination(Request $request, Unit $unit): RedirectResponse
    {
        StreamDestination::create($this->destination($request, true));

        return back()->with('status', 'Stream destination saved.');
    }

    public function updateDestination(Request $request, Unit $unit, StreamDestination $destination): RedirectResponse
    {
        $data = $this->destination($request, false);
        if (blank($data['stream_key'] ?? null)) {
            unset($data['stream_key']); // keep the saved key
        }
        $destination->update([...$data, 'is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Stream destination saved.');
    }

    public function destroyDestination(Unit $unit, StreamDestination $destination): RedirectResponse
    {
        $destination->delete();

        return back()->with('status', 'Stream destination removed.');
    }

    /**
     * Show a stream key in full, for copying into the encoder. Leaders only.
     */
    public function revealKey(Unit $unit, StreamDestination $destination): View
    {
        return view('unit.media.stream-key', ['unit' => $unit, 'destination' => $destination]);
    }

    /**
     * @return array<string, mixed>
     */
    private function destination(Request $request, bool $keyRequired): array
    {
        return $request->validate([
            'platform' => ['required', Rule::in(array_keys(StreamDestination::PLATFORMS))],
            'label' => ['required', 'string', 'max:100'],
            'server_url' => ['required', 'string', 'max:500', 'regex:#^rtmps?://#i'],
            'stream_key' => [$keyRequired ? 'required' : 'nullable', 'string', 'max:500'],
        ], ['server_url.regex' => 'Use the rtmp:// or rtmps:// server address from the platform\'s live settings.']);
    }
}
