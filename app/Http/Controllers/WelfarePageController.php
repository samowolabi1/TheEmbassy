<?php

namespace App\Http\Controllers;

use App\Models\WelfareItem;
use App\Models\WelfareNeed;
use App\Models\WelfareProject;
use App\Models\WelfareResponse;
use App\Services\Welfare\WelfarePage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The public Welfare page, and what people send in from it. Asking for help stays private:
 * members do that from their account.
 */
class WelfarePageController extends Controller
{
    public function __construct(private WelfarePage $page) {}

    public function show(Request $request): View
    {
        $content = $this->page->content();
        $member = $request->user()?->member;

        return view('pages.welfare', [
            'c' => $content,
            'fund' => $this->page->fund(),
            'needs' => WelfareNeed::showing()->get(),
            'items' => WelfareItem::showing()->get(),
            'projects' => WelfareProject::where('is_published', true)->orderByRaw("status = 'done'")->orderByDesc('starts_on')->with('album')->take(6)->get(),
            'impact' => $this->page->impact(),
            'testimonies' => $this->page->testimonies(),
            'calendar' => $this->page->calendar(),
            'you' => ['name' => $member?->name ?? $request->user()?->name, 'phone' => $member?->phone, 'email' => $request->user()?->email],
            'isMember' => $member !== null,
        ]);
    }

    public function pledge(Request $request): RedirectResponse
    {
        $data = $this->validated($request, [
            'welfare_item_id' => ['required', Rule::exists('welfare_items', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'drop_off_on' => ['nullable', 'date', 'after_or_equal:today'],
            'message' => ['nullable', 'string', 'max:500'],
        ], 'pledge');

        return $this->received($request, $data, 'pledge', 'items', 'Thank you! We\'ve noted what you\'ll bring. Drop it at the welfare desk, and we\'ll let you know when it arrives.');
    }

    public function partner(Request $request): RedirectResponse
    {
        $data = $this->validated($request, [
            'gives' => ['required', Rule::in(array_keys(WelfareResponse::GIVES))],
            'amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], 'partner');
        $data['amount'] = isset($data['amount']) ? $data['amount'] * 100 : null;

        return $this->received($request, $data, 'partner', 'partner', 'Thank you for wanting to partner with us! Someone from the welfare unit will be in touch.');
    }

    public function volunteer(Request $request): RedirectResponse
    {
        $areas = (array) ($this->page->content()['volunteer_areas'] ?? []);
        $data = $this->validated($request, [
            'areas' => ['required', 'array', 'min:1'],
            'areas.*' => [Rule::in($areas)],
            'days' => ['nullable', 'array'],
            'days.*' => [Rule::in(array_keys(WelfareResponse::DAYS))],
            'message' => ['nullable', 'string', 'max:1000'],
        ], 'volunteer', ['areas.required' => 'Choose at least one way you\'d like to help.']);

        return $this->received($request, $data, 'volunteer', 'volunteer', 'Thank you for offering to serve! The welfare HOD will call you about the next steps.');
    }

    public function message(Request $request): RedirectResponse
    {
        $data = $this->validated($request, [
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ], 'message');

        return $this->received($request, $data, 'message', 'contact', 'Thank you. Your message is with the welfare unit, and they\'ll get back to you.');
    }

    /**
     * Name and a way to reach them, plus the form's own fields. Errors come back in the form's own bag.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $rules, string $bag, array $messages = []): array
    {
        return $request->validateWithBag($bag, [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            ...$rules,
        ], ['phone.required' => 'Add a phone number so the welfare unit can reach you.', ...$messages]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function received(Request $request, array $data, string $type, string $anchor, string $thanks): RedirectResponse
    {
        // A hidden box people never see: anything typed in it came from a bot, so it's quietly dropped.
        if (! $request->filled('website')) {
            $response = WelfareResponse::create([...$data, 'type' => $type, 'user_id' => $request->user()?->id]);
            $this->page->arrived($response->load('item'));
        }

        return redirect()->to(route('welfare').'#'.$anchor)->with('status', $thanks);
    }
}
