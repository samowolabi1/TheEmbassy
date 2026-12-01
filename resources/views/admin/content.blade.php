@extends('layouts.admin', ['title' => 'Content & announcements', 'active' => 'content'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>Content &amp; announcements</h1>
            <span class="page-head__sub">What you publish here shows on the home page of the website.</span>
        </div>
    </header>

    <section class="box" id="top-bar">
        <div class="box__head">
            <h2>Top bar <x-tip text="The gold bar above the menu on every page of the website. It hides itself when the event is over or the programme closes." /></h2>
            <span class="pill {{ $bannerNow ? 'pill--ok' : 'pill--draft' }}">{{ $bannerNow ? 'Showing' : 'Hidden' }}</span>
        </div>

        @if ($bannerNow)
            <div style="display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: center; justify-content: space-between; padding: 12px 18px; border-radius: 14px; background: var(--gold-grad); color: var(--midnight); font-size: 14px; font-weight: 600; margin-bottom: 16px">
                <span>{{ $bannerNow['text'] }}</span>
                <span style="font-weight: 800; text-decoration: underline">{{ $bannerNow['cta'] }} →</span>
            </div>
        @elseif ($banner['enabled'] && $banner['saved'])
            <p class="box__note" style="margin-bottom: 16px">It's on, but hidden: what it points to is over, closed or not published. Choose something else below.</p>
        @endif

        <form method="POST" action="{{ route('admin.banner.update') }}" class="form" style="gap: 14px">
            @csrf
            @method('PUT')
            <label class="login__remember"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $banner['enabled']))>Show the top bar on the website</label>

            <fieldset class="choice-group">
                <legend class="field" style="margin-bottom: 8px">WHAT IT POINTS TO</legend>
                <div class="choices">
                    @foreach (\App\Support\SiteBanner::SOURCES as $key => $label)
                        <label class="choice"><input type="radio" name="source" value="{{ $key }}" @checked(old('source', $banner['source']) === $key)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
            </fieldset>

            <div class="row" style="gap: 14px; margin: 0">
                <label class="field" style="flex: 1 1 280px">EVENT
                    <select name="event_id">
                        <option value="">Choose an upcoming event</option>
                        @foreach ($bannerEvents as $event)
                            <option value="{{ $event->id }}" @selected((int) old('event_id', $banner['event_id']) === $event->id)>{{ $event->title }} · {{ $event->starts_at->format('D j M') }}</option>
                        @endforeach
                    </select>
                    @error('event_id') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <label class="field" style="flex: 1 1 280px">EMPOWERMENT PROGRAMME
                    <select name="programme_id">
                        <option value="">Choose a programme</option>
                        @foreach ($bannerProgrammes as $programme)
                            <option value="{{ $programme->id }}" @selected((int) old('programme_id', $banner['programme_id']) === $programme->id)>{{ $programme->title }}{{ $programme->closes_on ? ' · closes '.$programme->closes_on->format('j M') : '' }}</option>
                        @endforeach
                    </select>
                    @error('programme_id') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="row" style="gap: 14px; margin: 0">
                <label class="field" style="flex: 2 1 320px">MESSAGE (OPTIONAL FOR AN EVENT OR PROGRAMME)
                    <input type="text" name="text" value="{{ old('text', $banner['text']) }}" maxlength="90" placeholder="Leave empty to use the event or programme name">
                    @error('text') <span class="field-error">{{ $message }}</span> @enderror
                </label>
                <label class="field" style="flex: 1 1 180px">BUTTON (OPTIONAL)
                    <input type="text" name="cta" value="{{ old('cta', $banner['cta']) }}" maxlength="24" placeholder="e.g. Register now">
                    @error('cta') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </div>

            <label class="field">LINK (ONLY FOR "ANY LINK")
                <input type="text" name="url" value="{{ old('url', $banner['url']) }}" maxlength="255" placeholder="https://… or /give">
                @error('url') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <button type="submit" class="btn btn--gold" style="align-self: flex-start">Save top bar</button>
        </form>
    </section>

    <div class="row">
        <section class="box grow" id="new-announcement">
            <h2>New announcement</h2>
            <form method="POST" action="{{ route('admin.announcements.store') }}" class="form">
                @csrf
                @include('admin.partials.announcement-fields', ['announcement' => new \App\Models\Announcement])
                <button type="submit" class="btn btn--gold" style="align-self: flex-start">Save announcement</button>
            </form>
        </section>

        <aside class="side-col stack" style="gap: 12px; align-items: center">
            <span class="box__note" style="font-weight: 800; letter-spacing: 0.1em">PREVIEW</span>
            <div class="preview" aria-hidden="true">
                <div class="preview__screen">
                    <span class="preview__title">Announcements</span>
                    <div style="background: var(--white); border: 1px solid var(--line); border-radius: 18px; padding: 14px; display: flex; gap: 10px">
                        <span style="width: 36px; height: 36px; border-radius: 10px; background: var(--gold-grad); display: flex; align-items: center; justify-content: center; flex-shrink: 0"><x-crown :width="20" :height="17" fill="var(--midnight)" /></span>
                        <span class="stack" style="gap: 4px; min-width: 0">
                            <span id="preview-title" style="font-weight: 800; font-size: 14px; color: var(--navy); overflow-wrap: anywhere">Your title</span>
                            <span id="preview-body" style="font-size: 13px; line-height: 1.45; color: var(--body); overflow-wrap: anywhere">Your message</span>
                            <span style="font-size: 12px; color: var(--slate)">{{ config('church.short_name') }} · now</span>
                        </span>
                    </div>
                </div>
            </div>
            <span class="box__note" style="text-align: center; max-width: 300px">The newest three live announcements show on the home page. Use "Send" on an announcement to email members, send it on WhatsApp, notify the app, or share it to a WhatsApp group.</span>
        </aside>
    </div>

    <div class="row">
        <section class="box box--navy declaration-form" id="declaration" style="flex: 1 1 420px">
            <div class="box__head">
                <h2>Weekly declaration <x-tip text="Members say it from their account during the week and earn a reward. It also goes in the Monday email." /></h2>
                <span class="pill {{ $declaration->week_of->isSameDay($thisWeek) ? 'pill--ok' : 'pill--scheduled' }}">
                    {{ $declaration->week_of->isSameDay($thisWeek) ? 'This week' : ($declaration->week_of->isFuture() ? 'Upcoming' : 'Past') }}
                </span>
            </div>
            <nav class="week-picker" aria-label="Choose a week">
                @foreach ([$thisWeek->copy()->subWeek(), $thisWeek, $thisWeek->copy()->addWeek(), $thisWeek->copy()->addWeeks(2)] as $week)
                    <a href="{{ route('admin.content', ['week' => $week->toDateString()]) }}#declaration" @if ($week->isSameDay($declaration->week_of)) aria-current="page" @endif>
                        {{ $week->isSameDay($thisWeek) ? 'This week' : 'Week of '.$week->format('j M') }}
                    </a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('admin.declarations.store') }}" class="form" style="gap: 12px">
                @csrf
                <input type="hidden" name="week_of" value="{{ $declaration->week_of->toDateString() }}">
                <span style="font-size: 13px; color: var(--mist)">
                    For the week of <strong style="color: var(--white)">{{ $declaration->week_of->format('l j F') }}</strong>.
                    {{ $declaration->exists ? '' : 'Not saved yet: these lines are copied from the latest one.' }}
                </span>
                @foreach (range(0, 3) as $i)
                    <label class="field">LINE {{ $i + 1 }}
                        <input type="text" name="lines[]" value="{{ old("lines.$i", $declaration->lines[$i] ?? '') }}" required maxlength="160">
                        @error("lines.$i") <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                @endforeach
                <button type="submit" class="btn btn--gold" style="align-self: flex-start">Save declaration</button>
            </form>
        </section>

        <section class="box box--flush" style="flex: 1 1 460px">
            <div class="box__head">
                <h2>All announcements</h2>
                <nav class="tabs" aria-label="Filter announcements">
                    @foreach (['all' => 'All', 'live' => 'Live', 'scheduled' => 'Scheduled', 'draft' => 'Drafts'] as $key => $label)
                        <a href="{{ route('admin.content', $key === 'all' ? [] : ['show' => $key]) }}" class="tab" style="height: 34px; font-size: 13px" @if ($filter === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            @forelse ($announcements as $a)
                <div class="list-item">
                    <span class="list-item__main">
                        <span class="list-item__title">{{ $a->title }}</span>
                        <span class="list-item__meta">
                            {{ $a->tag }} ·
                            @switch($a->status())
                                @case('live') Live since {{ $a->published_at->format('j M, g:i A') }} @break
                                @case('scheduled') Goes live {{ $a->published_at->format('D j M, g:i A') }} @break
                                @default Edited {{ $a->updated_at->diffForHumans() }}
                            @endswitch
                        </span>
                    </span>
                    <span class="pill pill--{{ $a->status() }}">{{ $a->status() }}</span>
                    <span class="list-item__actions">
                        @if ($a->status() === 'live')
                            <a href="{{ route('admin.announcements.send', $a) }}" class="btn btn--ghost btn--xs">Send<span class="sr-only"> {{ $a->title }}</span></a>
                        @endif
                        <a href="{{ route('admin.announcements.edit', $a) }}" class="btn btn--ghost btn--xs">Edit<span class="sr-only"> {{ $a->title }}</span></a>
                        <form method="POST" action="{{ route('admin.announcements.destroy', $a) }}" data-confirm="Delete &quot;{{ $a->title }}&quot;?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn--danger btn--xs">Delete<span class="sr-only"> {{ $a->title }}</span></button>
                        </form>
                    </span>
                </div>
            @empty
                <p class="empty-state">No announcements here yet.</p>
            @endforelse
        </section>
    </div>
@endsection
