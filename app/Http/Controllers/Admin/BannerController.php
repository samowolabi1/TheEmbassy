<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\SiteBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BannerController extends Controller
{
    /**
     * Turn the gold bar above the header on or off and choose what it points to.
     */
    public function update(Request $request): RedirectResponse
    {
        $on = $request->boolean('enabled');

        $data = $request->validate([
            'source' => ['required', Rule::in(array_keys(SiteBanner::SOURCES))],
            'event_id' => [Rule::requiredIf($on && $request->input('source') === 'event'), 'nullable', 'integer', 'exists:events,id'],
            'programme_id' => [Rule::requiredIf($on && $request->input('source') === 'empowerment'), 'nullable', 'integer', 'exists:empowerment_programmes,id'],
            'text' => [Rule::requiredIf($on && $request->input('source') === 'custom'), 'nullable', 'string', 'max:90'],
            'cta' => ['nullable', 'string', 'max:24'],
            'url' => [Rule::requiredIf($on && $request->input('source') === 'custom'), 'nullable', 'string', 'max:255', 'regex:#^(https?://|/(?!/))#'],
        ], [
            'event_id.required' => 'Choose the event.',
            'programme_id.required' => 'Choose the empowerment programme.',
            'text.required' => 'Write the message for the bar.',
            'url.required' => 'Add the link the button opens.',
            'url.regex' => 'Start the link with https:// or / (a page on this website).',
        ]);

        Setting::putMany([
            'banner.enabled' => $on ? '1' : '0',
            'banner.source' => $data['source'],
            'banner.event_id' => $data['event_id'] ?? null,
            'banner.programme_id' => $data['programme_id'] ?? null,
            'banner.text' => $data['text'] ?? null,
            'banner.cta' => $data['cta'] ?? null,
            'banner.url' => $data['url'] ?? null,
        ]);

        $status = match (true) {
            ! $on => 'Top bar turned off. It no longer shows on the website.',
            SiteBanner::current() === null => 'Top bar saved, but it is hidden: what it points to is over or not published.',
            default => 'Top bar saved. It is on the website now.',
        };

        return redirect()->to(route('admin.content').'#top-bar')->with('status', $status);
    }
}
