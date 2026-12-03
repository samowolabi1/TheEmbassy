<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChurchNeed;
use App\Models\ChurchNeedPledge;
use App\Models\Fund;
use App\Services\Content\Images;
use App\Services\Finance\ChurchNeeds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The church's own needs on the Give page, run by staff who look after the money: what's
 * needed, what's been given towards each, and the items people have offered to provide.
 */
class ChurchNeedController extends Controller
{
    public function index(Request $request): View
    {
        $needs = ChurchNeed::with('fund')->withCount(['pledges as waiting' => fn ($q) => $q->where('status', 'new')])
            ->orderByRaw("case status when 'open' then 0 when 'met' then 1 else 2 end")->orderBy('position')->latest('id')->get();

        return view('admin.church-needs', [
            'needs' => $needs,
            'pledges' => ChurchNeedPledge::with(['need', 'handler'])
                ->when($request->integer('need'), fn ($q, $id) => $q->where('church_need_id', $id))
                ->orderByRaw("status = 'new' desc")->latest()->take(60)->get(),
            'filter' => $needs->firstWhere('id', $request->integer('need')),
            'funds' => Fund::active()->orderBy('name')->get(),
            'defaultFund' => Fund::active()->where('online', true)->where('name', 'like', '%building%')->value('id') ?? Fund::active()->where('online', true)->value('id'),
        ]);
    }

    public function store(Request $request, Images $images): RedirectResponse
    {
        $need = new ChurchNeed($this->validated($request));
        $need->forceFill(['created_by' => $request->user()->id]);
        $this->photo($request, $need, $images);
        $need->save();

        return redirect()->route('admin.church-needs.index')->with('status', 'Need added. It\'s on the Give page now.');
    }

    public function update(Request $request, ChurchNeed $need, Images $images): RedirectResponse
    {
        $need->fill($this->validated($request));
        $this->photo($request, $need, $images);
        $need->save();

        return redirect()->route('admin.church-needs.index')->with('status', 'Need saved.');
    }

    public function destroy(ChurchNeed $need, Images $images): RedirectResponse
    {
        if ($need->gifts()->exists() || $need->pledges()->exists()) {
            // Gifts and offers point at it, so it stays on record and just comes off the page.
            $need->update(['status' => 'closed']);

            return redirect()->route('admin.church-needs.index')->with('status', 'People have given to this need, so it has been closed rather than removed.');
        }
        $images->delete($need->photo_path, $need->photo_thumb_path);
        $need->delete();

        return redirect()->route('admin.church-needs.index')->with('status', 'Need removed.');
    }

    public function pledge(Request $request, ChurchNeedPledge $pledge, ChurchNeeds $messages): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(ChurchNeedPledge::STATUSES))]])['status'];
        $first = $pledge->status !== 'received' && $status === 'received';
        $pledge->forceFill(['status' => $status, 'handled_by' => $request->user()->id, 'handled_at' => now()])->save();
        if ($first) {
            $messages->thank($pledge->load('need'));
        }

        return back()->with('status', $first ? 'Marked as received, and '.$pledge->name.' has been thanked.' : 'Saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:800'],
            'fund_id' => ['required', Rule::exists('funds', 'id')->where('is_active', true)],
            'target' => ['nullable', 'integer', 'min:1', 'max:10000000000'],
            'received_offline' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'unit' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(array_keys(ChurchNeed::STATUSES))],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ], ['fund_id.required' => 'Choose the fund gifts to this need go to.']);
        unset($data['photo']);

        return [
            ...$data,
            'target' => $data['target'] ? $data['target'] * 100 : null,
            'received_offline' => (int) ($data['received_offline'] ?? 0) * 100,
            'position' => (int) ($data['position'] ?? 0),
            'accepts_items' => $request->boolean('accepts_items'),
        ];
    }

    private function photo(Request $request, ChurchNeed $need, Images $images): void
    {
        if ($request->boolean('remove_photo') || $request->hasFile('photo')) {
            $images->delete($need->photo_path, $need->photo_thumb_path);
            $need->photo_path = $need->photo_thumb_path = null;
        }
        if ($request->hasFile('photo')) {
            $stored = $images->store($request->file('photo'), 'church-needs', 1600, 640);
            $need->photo_path = $stored['path'];
            $need->photo_thumb_path = $stored['thumb_path'];
        }
    }
}
