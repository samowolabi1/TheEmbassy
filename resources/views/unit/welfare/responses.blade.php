@extends('layouts.unit', ['title' => 'Offers & messages', 'active' => 'welfare-responses'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>Offers &amp; messages</h1>
            <span class="page-head__sub">What people sent from the Welfare page: items they'll bring, partners, volunteers and messages.</span>
        </div>
        <div class="actions">
            <a href="{{ route('unit.welfare.page', $unit) }}" class="btn btn--outline">Edit the Welfare page</a>
        </div>
    </header>

    <nav class="tabs" aria-label="Kind">
        @foreach (\App\Models\WelfareResponse::TYPES as $key => $label)
            <a href="{{ route('unit.welfare.responses', [$unit, 'type' => $key]) }}" class="tab" @if ($type === $key) aria-current="page" @endif>{{ $label }}@if ($counts[$key] ?? 0) <span>{{ $counts[$key] }}</span>@endif</a>
        @endforeach
    </nav>

    @if ($type === 'volunteer')
        <p class="box__note">Before anyone visits homes or works with children, check them as you would any worker in a sensitive role.</p>
    @endif

    <section class="box box--flush">
        @forelse ($responses as $r)
            <div class="list-item" style="flex-wrap: wrap">
                <span class="list-item__main">
                    <span class="list-item__title">
                        {{ $r->name }}
                        @if ($r->type === 'pledge') · {{ $r->item?->amountOf((int) $r->quantity) }} {{ \Illuminate\Support\Str::lower((string) $r->item?->name) }}@endif
                        @if ($r->type === 'partner') · {{ \App\Models\WelfareResponse::GIVES[$r->gives] ?? '' }}{{ $r->amount ? ', about ₦'.number_format(intdiv($r->amount, 100)).' a month' : '' }}@endif
                    </span>
                    <span class="list-item__meta">
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>
                        @if ($r->email) · <a href="mailto:{{ $r->email }}">{{ $r->email }}</a>@endif
                        · sent {{ $r->created_at->format('j M, g:i A') }}
                        @if ($r->drop_off_on) · bringing it {{ $r->drop_off_on->format('D j M') }}@endif
                        @if ($r->handler) · {{ \Illuminate\Support\Str::lower($r->statusLabel()) }} by {{ $r->handler->name }}, {{ $r->handled_at->format('j M') }}@endif
                    </span>
                    @if ($r->type === 'volunteer')
                        <span class="list-item__meta">{{ implode(', ', (array) $r->areas) }}@if ($r->days) · free {{ \Illuminate\Support\Str::lower(implode(', ', array_map(fn ($d) => \App\Models\WelfareResponse::DAYS[$d] ?? $d, (array) $r->days))) }}@endif</span>
                    @endif
                    @if ($r->message)<span class="report-quote">{{ $r->message }}</span>@endif
                </span>
                <form method="POST" action="{{ route('unit.welfare.respond', [$unit, $r]) }}" class="actions">
                    @csrf
                    <label class="sr-only" for="status-{{ $r->id }}">Status</label>
                    <select id="status-{{ $r->id }}" name="status">
                        @foreach (\App\Models\WelfareResponse::STATUSES[$r->type] as $key => $label)
                            <option value="{{ $key }}" @selected($r->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn--navy btn--sm">Save</button>
                </form>
            </div>
        @empty
            <p class="empty-state">Nothing here yet.</p>
        @endforelse
        @include('admin.partials.pager', ['paginator' => $responses])
    </section>
@endsection
