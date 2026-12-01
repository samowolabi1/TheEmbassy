@extends('layouts.app', ['title' => 'My classes', 'active' => null])

@section('content')
    <section class="container notices-hero stack" style="gap: 12px">
        <a href="{{ route('account') }}" class="back-link"><x-icon name="chevron-left" :size="16" />My account</a>
        <span class="eyebrow">MY CLASSES</span>
        <h1 class="display notices-hero__title">Growing in the faith.</h1>
        <p class="lede" style="max-width: 680px">The church's classes you've done and the ones you're in. The Training unit adds you to a class and records your result.</p>
    </section>

    <section class="container section--tight section--last">
        @if ($needed->isNotEmpty())
            <div class="training-next">
                <strong>Next for you as a {{ strtolower($member->rankLabel()) }}:</strong>
                {{ $needed->join(', ', ' and ') }}. Speak to the Training unit, or your unit's head, about the next class.
            </div>
        @endif

        @if ($current->isNotEmpty())
            <h2 class="h2 h2--sm" style="margin-top: 32px">In class now</h2>
            <div class="training-cards">
                @foreach ($current as $e)
                    @php($c = $e->trainingClass)
                    @php($upcoming = $c->sessions->filter(fn ($s) => ! $s->cancelled && $s->starts_at->gte(now()->startOfDay()))->take(4))
                    <article class="card training-card">
                        <span class="eyebrow">{{ strtoupper($c->course->name) }}</span>
                        <h3 class="training-card__title">{{ $c->title }}</h3>
                        <p class="training-card__meta">
                            {{ $c->when() }}@if ($c->schedule)<br>{{ $c->schedule }}@endif @if ($c->venue)<br>{{ $c->venue }}@endif
                            @if ($c->teachers->isNotEmpty())<br>Taught by {{ $c->teachers->pluck('name')->join(', ', ' and ') }}@endif
                        </p>
                        @if ($c->status === 'finished')
                            <p class="training-card__dates" style="margin: 0">The class has finished. Your result will show here once the Training unit records it.</p>
                        @elseif ($upcoming->isNotEmpty())
                            <ul class="training-card__dates">
                                @foreach ($upcoming as $s)
                                    <li><strong>{{ $s->starts_at->format('D j M') }}</strong> {{ $s->starts_at->format('g:i A') }}@if ($s->topic) · {{ $s->topic }}@endif</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($c->online_url)
                            <a href="{{ $c->online_url }}" target="_blank" rel="noopener" class="btn btn--outline btn--md" style="align-self: flex-start">Join online</a>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif

        <h2 class="h2 h2--sm" style="margin-top: 32px">My record</h2>
        <ul class="training-record card">
            @foreach ($records as $r)
                <li @class(['is-done' => $r['done']])>
                    <span class="training-record__mark" aria-hidden="true">{{ $r['done'] ? '✓' : '' }}</span>
                    <span class="training-record__main">
                        <strong>{{ $r['label'] }}</strong>
                        <span>
                            @if ($r['class'])
                                Passed in {{ $r['class']->trainingClass->title }}, {{ $r['class']->decided_at?->format('j M Y') }}
                            @elseif ($r['done'])
                                Done (from your own answer)
                            @else
                                Not yet
                            @endif
                        </span>
                    </span>
                </li>
            @endforeach
        </ul>

        @if ($other->isNotEmpty())
            <h2 class="h2 h2--sm" style="margin-top: 32px">Other classes</h2>
            <ul class="training-record card">
                @foreach ($other as $e)
                    <li @class(['is-done' => $e->status === 'passed'])>
                        <span class="training-record__mark" aria-hidden="true">{{ $e->status === 'passed' ? '✓' : '' }}</span>
                        <span class="training-record__main">
                            <strong>{{ $e->trainingClass->title }}</strong>
                            <span>{{ $e->statusLabel() }}@if ($e->decided_at), {{ $e->decided_at->format('j M Y') }}@endif @if ($e->result_note) · {{ $e->result_note }}@endif</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
