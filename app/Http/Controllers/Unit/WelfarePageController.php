<?php

namespace App\Http\Controllers\Unit;

use App\Http\Controllers\Controller;
use App\Models\Fund;
use App\Models\GalleryAlbum;
use App\Models\PageContent;
use App\Models\Unit;
use App\Models\WelfareItem;
use App\Models\WelfareNeed;
use App\Models\WelfareProject;
use App\Models\WelfareResponse;
use App\Services\Content\Images;
use App\Services\Welfare\WelfarePage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The welfare HOD runs the public Welfare page from here: its words, the current needs, the
 * items wishlist, projects, and what people send in (item promises, partners, volunteers, messages).
 */
class WelfarePageController extends Controller
{
    public const TABS = ['needs' => 'Current needs', 'items' => 'Items wishlist', 'projects' => 'Projects', 'words' => 'Page words'];

    public function __construct(private WelfarePage $page) {}

    public function index(Request $request, Unit $unit): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'needs';

        return view('unit.welfare.page', [
            'unit' => $unit,
            'tab' => $tab,
            'c' => $this->page->content(),
            'fund' => $this->page->fund(),
            'funds' => Fund::active()->where('online', true)->orderBy('name')->get(),
            'needs' => WelfareNeed::orderByRaw("status = 'open' desc")->orderBy('position')->latest('id')->get(),
            'items' => WelfareItem::withCount(['pledges as waiting' => fn ($q) => $q->where('status', 'new')])->orderByDesc('is_active')->orderBy('position')->orderBy('name')->get(),
            'projects' => WelfareProject::with('album')->latest('starts_on')->latest('id')->get(),
            'albums' => GalleryAlbum::orderByDesc('taken_on')->take(60)->get(['id', 'title']),
            'waiting' => WelfareResponse::where('status', 'new')->count(),
        ]);
    }

    public function words(Request $request, Unit $unit): RedirectResponse
    {
        $data = $request->validate([
            'headline' => ['required', 'string', 'max:120'],
            'intro' => ['nullable', 'string', 'max:500'],
            'scripture' => ['nullable', 'string', 'max:400'],
            'scripture_ref' => ['nullable', 'string', 'max:60'],
            'about' => ['nullable', 'string', 'max:3000'],
            'help_title' => ['array', 'max:12'],
            'help_title.*' => ['nullable', 'string', 'max:60'],
            'help_text' => ['array', 'max:12'],
            'help_text.*' => ['nullable', 'string', 'max:300'],
            'how_we_decide' => ['nullable', 'string', 'max:1500'],
            'fund_id' => ['nullable', Rule::exists('funds', 'id')->where('is_active', true)->where('online', true)],
            'donate_intro' => ['nullable', 'string', 'max:500'],
            'items_intro' => ['nullable', 'string', 'max:500'],
            'items_accepted' => ['nullable', 'string', 'max:1500'],
            'items_not_accepted' => ['nullable', 'string', 'max:1500'],
            'drop_off' => ['nullable', 'string', 'max:500'],
            'partner_intro' => ['nullable', 'string', 'max:800'],
            'volunteer_intro' => ['nullable', 'string', 'max:800'],
            'volunteer_areas' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_whatsapp' => ['nullable', 'string', 'max:40'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        $help = [];
        foreach ($data['help_title'] ?? [] as $i => $title) {
            if (trim((string) $title) !== '') {
                $help[] = [trim($title), trim((string) ($data['help_text'][$i] ?? ''))];
            }
        }
        $areas = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', (string) ($data['volunteer_areas'] ?? ''))))));
        unset($data['help_title'], $data['help_text']);

        PageContent::put('welfare', [...$data, 'how_we_help' => $help, 'volunteer_areas' => array_slice($areas, 0, 12), 'fund_id' => ($data['fund_id'] ?? null) ? (int) $data['fund_id'] : null]);

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'words'])->with('status', 'Welfare page saved.');
    }

    public function storeNeed(Request $request, Unit $unit): RedirectResponse
    {
        WelfareNeed::create($this->need($request));

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'needs'])->with('status', 'Need added to the Welfare page.');
    }

    public function updateNeed(Request $request, Unit $unit, WelfareNeed $need): RedirectResponse
    {
        $need->update($this->need($request));

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'needs'])->with('status', 'Need saved.');
    }

    public function destroyNeed(Unit $unit, WelfareNeed $need): RedirectResponse
    {
        if ($need->gifts()->exists()) {
            // Gifts point at it, so the record stays; it just comes off the page.
            $need->update(['status' => 'closed']);

            return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'needs'])->with('status', 'People have given to this need, so it has been closed rather than removed.');
        }
        $need->delete();

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'needs'])->with('status', 'Need removed.');
    }

    public function storeItem(Request $request, Unit $unit): RedirectResponse
    {
        WelfareItem::create($this->item($request));

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'items'])->with('status', 'Item added to the wishlist.');
    }

    public function updateItem(Request $request, Unit $unit, WelfareItem $item): RedirectResponse
    {
        $item->update($this->item($request));

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'items'])->with('status', 'Item saved.');
    }

    public function destroyItem(Unit $unit, WelfareItem $item): RedirectResponse
    {
        if ($item->pledges()->exists()) {
            // Keep the record of what people brought; just take it off the page.
            $item->update(['is_active' => false]);

            return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'items'])->with('status', 'Item taken off the page. What people brought is kept.');
        }
        $item->delete();

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'items'])->with('status', 'Item removed.');
    }

    public function storeProject(Request $request, Unit $unit, Images $images): RedirectResponse
    {
        $project = new WelfareProject($this->project($request));
        $this->photo($request, $project, $images);
        $project->save();

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'projects'])->with('status', 'Project saved.');
    }

    public function updateProject(Request $request, Unit $unit, WelfareProject $project, Images $images): RedirectResponse
    {
        $project->fill($this->project($request));
        $this->photo($request, $project, $images);
        $project->save();

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'projects'])->with('status', 'Project saved.');
    }

    public function destroyProject(Unit $unit, WelfareProject $project, Images $images): RedirectResponse
    {
        $images->delete($project->photo_path, $project->photo_thumb_path);
        $project->delete();

        return redirect()->route('unit.welfare.page', [$unit, 'tab' => 'projects'])->with('status', 'Project removed.');
    }

    public function responses(Request $request, Unit $unit): View
    {
        $type = array_key_exists((string) $request->query('type'), WelfareResponse::TYPES) ? $request->query('type') : 'pledge';

        return view('unit.welfare.responses', [
            'unit' => $unit,
            'type' => $type,
            'counts' => WelfareResponse::where('status', 'new')->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
            'responses' => WelfareResponse::where('type', $type)->with(['item', 'handler'])
                ->orderByRaw("status = 'new' desc")->latest()->paginate(30)->withQueryString(),
        ]);
    }

    public function respond(Request $request, Unit $unit, WelfareResponse $response): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(WelfareResponse::STATUSES[$response->type]))]])['status'];
        $first = $response->status !== 'received' && $status === 'received';

        $response->forceFill(['status' => $status, 'handled_by' => $request->user()->id, 'handled_at' => now()])->save();
        if ($first) {
            $this->page->thank($response->load('item'));
        }

        return back()->with('status', $first ? 'Marked as received, and '.$response->name.' has been thanked.' : 'Saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function need(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:600'],
            'target' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'received_offline' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'status' => ['required', Rule::in(array_keys(WelfareNeed::STATUSES))],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        return [
            ...$data,
            'target' => $data['target'] ? $data['target'] * 100 : null,
            'received_offline' => (int) ($data['received_offline'] ?? 0) * 100,
            'position' => (int) ($data['position'] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'unit' => ['nullable', 'string', 'max:30'],
            'needed' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'received_extra' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        return [
            ...$data,
            'received_extra' => (int) ($data['received_extra'] ?? 0),
            'position' => (int) ($data['position'] ?? 0),
            'urgent' => $request->boolean('urgent'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function project(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'status' => ['required', Rule::in(array_keys(WelfareProject::STATUSES))],
            'gallery_album_id' => ['nullable', Rule::exists('gallery_albums', 'id')],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);
        unset($data['photo']);

        return [...$data, 'is_published' => $request->boolean('is_published')];
    }

    private function photo(Request $request, WelfareProject $project, Images $images): void
    {
        if ($request->boolean('remove_photo') || $request->hasFile('photo')) {
            $images->delete($project->photo_path, $project->photo_thumb_path);
            $project->photo_path = $project->photo_thumb_path = null;
        }
        if ($request->hasFile('photo')) {
            $stored = $images->store($request->file('photo'), 'welfare', 1600, 640);
            $project->photo_path = $stored['path'];
            $project->photo_thumb_path = $stored['thumb_path'];
        }
    }
}
