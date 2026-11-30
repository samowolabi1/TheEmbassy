@extends('layouts.app', [
    'title' => 'Welfare',
    'active' => 'welfare',
    'description' => 'How the welfare unit at '.config('church.short_name').' cares for members, and how you can give, bring items, partner or volunteer.',
])

@php
    $naira = fn (int $kobo) => '₦'.number_format(intdiv($kobo, 100));
    $lines = fn ($text) => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
    $paragraphs = fn ($text) => array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim((string) $text)))));
    $giveUrl = fn ($need = null) => route('give', array_filter(['fund' => $fund?->id, 'need' => $need?->id])).'#amount';
    $openNeeds = $needs->where('status', 'open');
    $whatsapp = $c['contact_whatsapp'] ? 'https://wa.me/'.preg_replace('/\D/', '', preg_replace('/^0/', '234', (string) $c['contact_whatsapp'])) : null;
    $jump = array_filter([
        'help' => 'How we help',
        'request' => 'Ask for help',
        'give' => 'Give',
        'items' => 'Bring items',
        'partner' => 'Partner',
        'volunteer' => 'Volunteer',
        'needs' => $needs->isNotEmpty() ? 'Current needs' : null,
        'projects' => $projects->isNotEmpty() ? 'Projects' : null,
        'impact' => $impact || $testimonies->isNotEmpty() ? 'Impact' : null,
        'calendar' => $calendar->isNotEmpty() ? 'Calendar' : null,
        'contact' => 'Contact',
    ]);
    // Who's filling in a form: their details are ready filled when they're signed in.
    $who = fn (string $form) => view('pages.partials.welfare-who', ['you' => $you, 'form' => $form])->render();
    // Several forms share field names, so a form only gets back what was typed into it.
    $old = fn (string $form, string $key, $default = null) => old('_form') === $form ? old($key, $default) : $default;
@endphp

@section('content')
    <section class="page-hero bg-navy on-dark">
        <x-crown :width="560" :height="470" jewels class="crown-bg" style="right: -120px; bottom: -150px; opacity: 0.08" />
        <div class="container page-hero__inner">
            <span class="eyebrow">WELFARE</span>
            <h1 class="display page-hero__title">{{ $c['headline'] }}</h1>
            @if ($c['intro'])
                <p class="page-hero__text">{{ $c['intro'] }}</p>
            @endif
            @if ($c['scripture'])
                <p class="welfare-verse">“{{ $c['scripture'] }}” <span>{{ $c['scripture_ref'] }}</span></p>
            @endif
        </div>
    </section>

    <nav class="container welfare-jump" aria-label="On this page">
        @foreach ($jump as $id => $label)
            <a href="#{{ $id }}">{{ $label }}</a>
        @endforeach
    </nav>

    {{-- 1. About --}}
    <section id="about" class="container section--tight welfare-about">
        <div class="stack" style="gap: 14px">
            <span class="eyebrow">ABOUT WELFARE</span>
            @foreach ($paragraphs($c['about']) as $p)
                <p class="body-copy">{!! nl2br(e($p)) !!}</p>
            @endforeach
        </div>
    </section>

    {{-- 2. How we help --}}
    @if ($c['how_we_help'])
        <section id="help" class="container section--tight">
            <div class="section-head welfare-section-head"><div class="stack" style="gap: 8px"><span class="eyebrow">HOW WE HELP</span><h2 class="h2">Care for the whole person</h2></div></div>
            <div class="welfare-help">
                @foreach ($c['how_we_help'] as [$title, $text])
                    <div class="welfare-help__item">
                        <span class="welfare-help__title">{{ $title }}</span>
                        <span>{{ $text }}</span>
                    </div>
                @endforeach
            </div>
            @if ($c['how_we_decide'])
                <details class="welfare-decide card">
                    <summary>How we decide who gets help</summary>
                    <p>{{ $c['how_we_decide'] }}</p>
                </details>
            @endif
        </section>
    @endif

    {{-- 3. Request assistance: members only, privately from their account --}}
    <section id="request" class="container section--tight">
        <div class="welfare-request bg-gold">
            <div class="stack" style="gap: 8px">
                <span class="eyebrow eyebrow--ink">REQUEST ASSISTANCE</span>
                <h2 class="h2 h2--sm">Going through a hard time?</h2>
                @if ($isMember)
                    <p>Ask the welfare unit for help privately from your account. Only the welfare team and the pastors see what you write.</p>
                @else
                    <p>Members ask for help privately from their account, and only the welfare team and the pastors see it. Not a member yet? Join the church family, or talk to us below.</p>
                @endif
            </div>
            <div class="welfare-request__actions">
                @if ($isMember)
                    <a href="{{ route('account.welfare') }}" class="btn btn--navy">Ask for help</a>
                @elseif (auth()->check())
                    {{-- A staff login without a membership has no welfare page of its own. --}}
                    <a href="#contact" class="btn btn--navy">Talk to us</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn--navy">Sign in to ask</a>
                    <a href="#contact" class="btn btn--outline-ink">Talk to us</a>
                @endif
            </div>
        </div>
    </section>

    {{-- 4. Donate --}}
    <section id="give" class="container section--tight">
        <div class="welfare-split card">
            <div class="stack" style="gap: 10px">
                <span class="eyebrow">DONATE TO WELFARE</span>
                <h2 class="h2 h2--sm">Give towards members in need</h2>
                @if ($c['donate_intro'])<p class="body-copy">{{ $c['donate_intro'] }}</p>@endif
            </div>
            <div class="welfare-split__actions">
                <a href="{{ $giveUrl() }}" class="btn btn--gold">Give to welfare</a>
                @if ($openNeeds->isNotEmpty())
                    <a href="#needs" class="btn btn--outline">See current needs</a>
                @endif
            </div>
        </div>
    </section>

    {{-- 5. Items --}}
    <section id="items" class="container section--tight">
        <div class="section-head welfare-section-head"><div class="stack" style="gap: 8px"><span class="eyebrow">DONATE ITEMS</span><h2 class="h2">Bring something with you</h2></div></div>
        @if ($c['items_intro'])<p class="body-copy welfare-lead">{{ $c['items_intro'] }}</p>@endif

        <div class="welfare-items">
            <div class="stack" style="gap: 14px">
                @if ($items->isNotEmpty())
                    <ul class="welfare-wishlist">
                        @foreach ($items as $item)
                            @php($still = $item->stillNeeded())
                            <li @class(['is-met' => $still === 0])>
                                <span class="welfare-wishlist__name">{{ $item->name }}@if ($item->urgent && $still !== 0) <span class="pill pill--warn">Urgent</span>@endif</span>
                                <span class="welfare-wishlist__count">
                                    @if ($still === 0)
                                        Got enough, thank you
                                    @elseif ($item->needed)
                                        {{ $item->amountOf($still) }} still needed
                                    @else
                                        Always welcome
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="welfare-lists">
                    @if ($lines($c['items_accepted']))
                        <div><span class="welfare-lists__head">We gladly take</span><ul>@foreach ($lines($c['items_accepted']) as $l)<li>{{ $l }}</li>@endforeach</ul></div>
                    @endif
                    @if ($lines($c['items_not_accepted']))
                        <div><span class="welfare-lists__head welfare-lists__head--no">Please don't bring</span><ul>@foreach ($lines($c['items_not_accepted']) as $l)<li>{{ $l }}</li>@endforeach</ul></div>
                    @endif
                </div>
                @if ($c['drop_off'])<p class="welfare-dropoff"><strong>Where to bring it:</strong> {{ $c['drop_off'] }}</p>@endif
            </div>

            @php($wanted = $items->filter(fn ($i) => $i->stillNeeded() !== 0))
            @if ($wanted->isNotEmpty())
                <form method="POST" action="{{ route('welfare.pledge') }}" class="card welfare-form" novalidate>
                    @csrf
                    <span class="welfare-form__title">I'll bring something</span>
                    <label class="honeypot" aria-hidden="true">Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    <div class="welfare-form__row">
                        <label class="field">What
                            <select name="welfare_item_id" required>
                                @foreach ($wanted as $item)
                                    <option value="{{ $item->id }}" @selected((int) old('welfare_item_id') === $item->id)>{{ $item->name }}@if ($item->unit) ({{ $item->unit }})@endif</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="field">How many
                            <input type="number" name="quantity" min="1" max="10000" inputmode="numeric" value="{{ old('quantity', 1) }}" required>
                        </label>
                    </div>
                    <label class="field">When you'll bring it (optional)
                        <input type="date" name="drop_off_on" min="{{ today()->toDateString() }}" value="{{ old('drop_off_on') }}">
                    </label>
                    {!! $who('pledge') !!}
                    <button type="submit" class="btn btn--gold">Promise to bring it</button>
                </form>
            @endif
        </div>
    </section>

    {{-- 6. Partner --}}
    <section id="partner" class="container section--tight">
        <div class="welfare-items">
            <div class="stack" style="gap: 10px">
                <span class="eyebrow">BECOME A WELFARE PARTNER</span>
                <h2 class="h2 h2--sm">Give regularly</h2>
                @if ($c['partner_intro'])<p class="body-copy">{{ $c['partner_intro'] }}</p>@endif
                <p class="welfare-note">Nothing is taken from your account automatically. We'll agree how you'd like to give when we talk.</p>
            </div>
            <form method="POST" action="{{ route('welfare.partner') }}" class="card welfare-form" novalidate>
                @csrf
                <span class="welfare-form__title">I'd like to partner</span>
                <label class="honeypot" aria-hidden="true">Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                <fieldset class="welfare-form__set">
                    <legend>I'd like to give</legend>
                    <div class="pill-choices">
                        @foreach (\App\Models\WelfareResponse::GIVES as $key => $label)
                            <label class="pill-choice"><input type="radio" name="gives" value="{{ $key }}" @checked($old('partner', 'gives', 'money') === $key)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="field">About how much each month, in naira (optional)
                    <input type="number" name="amount" min="0" inputmode="numeric" value="{{ $old('partner', 'amount') }}" placeholder="e.g. 10000">
                </label>
                {!! $who('partner') !!}
                <label class="field">Anything else (optional)
                    <textarea name="message" maxlength="1000" rows="3">{{ $old('partner', 'message') }}</textarea>
                </label>
                <button type="submit" class="btn btn--gold">Become a partner</button>
            </form>
        </div>
    </section>

    {{-- 7. Volunteer --}}
    <section id="volunteer" class="container section--tight">
        <div class="welfare-items">
            <div class="stack" style="gap: 10px">
                <span class="eyebrow">VOLUNTEER</span>
                <h2 class="h2 h2--sm">Serve with the welfare unit</h2>
                @if ($c['volunteer_intro'])<p class="body-copy">{{ $c['volunteer_intro'] }}</p>@endif
            </div>
            <form method="POST" action="{{ route('welfare.volunteer') }}" class="card welfare-form" novalidate>
                @csrf
                <span class="welfare-form__title">I'd like to help</span>
                <label class="honeypot" aria-hidden="true">Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                <fieldset class="welfare-form__set">
                    <legend>How you'd like to help</legend>
                    <div class="pill-choices">
                        @foreach ((array) $c['volunteer_areas'] as $area)
                            <label class="pill-choice"><input type="checkbox" name="areas[]" value="{{ $area }}" @checked(in_array($area, (array) $old('volunteer', 'areas', []), true))><span>{{ $area }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset class="welfare-form__set">
                    <legend>When you're free (optional)</legend>
                    <div class="pill-choices">
                        @foreach (\App\Models\WelfareResponse::DAYS as $key => $label)
                            <label class="pill-choice"><input type="checkbox" name="days[]" value="{{ $key }}" @checked(in_array($key, (array) $old('volunteer', 'days', []), true))><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                {!! $who('volunteer') !!}
                <label class="field">Skills or experience (optional)
                    <textarea name="message" maxlength="1000" rows="3" placeholder="e.g. I'm a nurse, I have a car">{{ $old('volunteer', 'message') }}</textarea>
                </label>
                <button type="submit" class="btn btn--gold">Offer to volunteer</button>
            </form>
        </div>
    </section>

    {{-- 8. Current needs: never anyone's name or story --}}
    @if ($needs->isNotEmpty())
        <section id="needs" class="container section--tight">
            <div class="section-head welfare-section-head"><div class="stack" style="gap: 8px"><span class="eyebrow">CURRENT WELFARE NEEDS</span><h2 class="h2">Where your gift goes now</h2></div></div>
            <p class="welfare-note welfare-lead">To protect people's dignity, we never name anyone we're helping.</p>
            <div class="welfare-needs">
                @foreach ($needs as $need)
                    <article @class(['card welfare-need', 'is-met' => $need->status !== 'open'])>
                        <h3 class="welfare-need__title">{{ $need->title }}</h3>
                        @if ($need->description)<p>{{ $need->description }}</p>@endif
                        @if ($need->target)
                            <div class="progress" role="progressbar" aria-label="Raised so far" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $need->percent() }}"><span style="width: {{ $need->percent() }}%"></span></div>
                            <span class="welfare-need__sum"><strong>{{ $naira($need->raised()) }}</strong> of {{ $naira($need->target) }}</span>
                        @elseif ($need->raised() > 0)
                            <span class="welfare-need__sum"><strong>{{ $naira($need->raised()) }}</strong> given so far</span>
                        @endif
                        @if ($need->status === 'open')
                            <a href="{{ $giveUrl($need) }}" class="btn btn--navy btn--md">Give to this</a>
                        @else
                            <span class="pill pill--ok">Met, thank you</span>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 9. Projects --}}
    @if ($projects->isNotEmpty())
        <section id="projects" class="container section--tight">
            <div class="section-head welfare-section-head"><div class="stack" style="gap: 8px"><span class="eyebrow">OUR PROJECTS</span><h2 class="h2">Outreaches and projects</h2></div></div>
            <div class="welfare-projects">
                @foreach ($projects as $project)
                    <article class="card welfare-project">
                        @if ($project->thumbUrl())
                            <img src="{{ $project->thumbUrl() }}" alt="" loading="lazy" decoding="async">
                        @endif
                        <div class="welfare-project__body">
                            <span class="pill {{ $project->status === 'done' ? 'pill--ok' : ($project->status === 'ongoing' ? 'pill--live' : 'pill--info') }}">{{ \App\Models\WelfareProject::STATUSES[$project->status] }}</span>
                            <h3 class="welfare-need__title">{{ $project->title }}</h3>
                            @if ($project->when())<span class="welfare-note">{{ $project->when() }}</span>@endif
                            @if ($project->summary)<p>{{ $project->summary }}</p>@endif
                            @if ($project->album)
                                <a href="{{ route('gallery.show', $project->album) }}" class="btn btn--outline btn--sm">See the photos</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 10. Impact and testimonies --}}
    @if ($impact || $testimonies->isNotEmpty())
        <section id="impact" class="container section--tight">
            <div class="section-head welfare-section-head"><div class="stack" style="gap: 8px"><span class="eyebrow">IMPACT &amp; TESTIMONIES</span><h2 class="h2">What God is doing</h2></div></div>
            @if ($impact)
                <div class="welfare-impact bg-navy on-dark">
                    @foreach ($impact as $label => $number)
                        <div><span class="welfare-impact__n">{{ number_format($number) }}</span><span>{{ $label }} this year</span></div>
                    @endforeach
                </div>
            @endif
            @if ($testimonies->isNotEmpty())
                <div class="testimony-grid" style="margin-top: 20px">
                    @foreach ($testimonies as $t)
                        <a href="{{ route('testimonies.show', $t) }}" class="testimony-card">
                            <span class="testimony-card__tag">{{ $t->categoryLabel() }}</span>
                            <span class="testimony-card__title">{{ $t->title }}</span>
                            <span class="testimony-card__text">{{ $t->excerpt(200) }}</span>
                            <span class="testimony-card__by">{{ $t->byline() }} · {{ $t->published_at->format('j M Y') }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- 11. Calendar --}}
    @if ($calendar->isNotEmpty())
        <section id="calendar" class="container section--tight">
            <div class="section-head welfare-section-head"><div class="stack" style="gap: 8px"><span class="eyebrow">WELFARE CALENDAR</span><h2 class="h2">Coming up</h2></div></div>
            <ol class="welfare-calendar card">
                @foreach ($calendar as $row)
                    <li>
                        <span class="welfare-calendar__date"><strong>{{ $row['date']->format('j') }}</strong>{{ $row['date']->format('M') }}</span>
                        <a href="{{ $row['url'] }}" class="welfare-calendar__what"><strong>{{ $row['title'] }}</strong>@if ($row['detail'])<span>{{ $row['detail'] }}</span>@endif</a>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- 12. Contact --}}
    <section id="contact" class="container section--tight section--last">
        <div class="welfare-items">
            <div class="stack" style="gap: 12px">
                <span class="eyebrow">CONTACT WELFARE</span>
                <h2 class="h2 h2--sm">Talk to the welfare unit</h2>
                <p class="body-copy">Questions, ideas or a word of thanks: send it here and it goes straight to the welfare team.</p>
                @if ($c['contact_phone'] || $whatsapp || $c['contact_email'])
                    <div class="welfare-split__actions">
                        @if ($c['contact_phone'])<a href="tel:{{ preg_replace('/[^\d+]/', '', $c['contact_phone']) }}" class="btn btn--outline">Call {{ $c['contact_phone'] }}</a>@endif
                        @if ($whatsapp)<a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn--outline">WhatsApp</a>@endif
                        @if ($c['contact_email'])<a href="mailto:{{ $c['contact_email'] }}" class="btn btn--outline">Email</a>@endif
                    </div>
                @endif
            </div>
            <form method="POST" action="{{ route('welfare.message') }}" class="card welfare-form" novalidate>
                @csrf
                <span class="welfare-form__title">Send a message</span>
                <label class="honeypot" aria-hidden="true">Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                {!! $who('message') !!}
                <label class="field">Message
                    <textarea name="message" maxlength="2000" rows="4" required>{{ $old('message', 'message') }}</textarea>
                </label>
                <button type="submit" class="btn btn--gold">Send to welfare</button>
            </form>
        </div>
    </section>
@endsection
