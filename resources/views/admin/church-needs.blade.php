@extends('layouts.admin', ['title' => 'Church needs', 'active' => 'church-needs'])

@php($naira = fn (int $kobo) => '₦'.number_format(intdiv($kobo, 100)))

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>Church needs</h1>
            <span class="page-head__sub">What the church itself needs, shown on the <a href="{{ route('give') }}#church-needs" target="_blank" rel="noopener">Give page</a>. People give online towards a need (it goes to the fund you choose) or offer to provide the item; mark items received and they're thanked.</span>
        </div>
    </header>

    <div class="row">
        <section class="box box--flush grow">
            <div class="box__head"><h2>Needs</h2></div>
            @forelse ($needs as $need)
                <details class="list-item list-item--edit">
                    <summary>
                        @if ($need->thumbUrl())<img src="{{ $need->thumbUrl() }}" alt="" width="56" height="40" style="border-radius: 8px; object-fit: cover">@endif
                        <span class="list-item__main">
                            <span class="list-item__title">{{ $need->title }}</span>
                            <span class="list-item__meta">
                                {{ $naira($need->raised()) }} given{{ $need->target ? ' of '.$naira($need->target).' ('.$need->percent().'%)' : '' }}
                                @if ($need->accepts_items) · {{ $need->quantity ? $need->itemsReceived().' of '.$need->amountOf($need->quantity) : $need->amountOf($need->itemsReceived()) }} in{{ $need->itemsPromised() ? ', '.$need->itemsPromised().' promised' : '' }} @endif
                                · {{ $need->fund?->name ?? 'No fund' }}
                            </span>
                        </span>
                        @if ($need->waiting)<a href="{{ route('admin.church-needs.index', ['need' => $need->id]) }}#offers" class="pill pill--gold">{{ $need->waiting }} to receive</a>@endif
                        <span @class(['pill', 'pill--live' => $need->status === 'open', 'pill--ok' => $need->status === 'met', 'pill--draft' => $need->status === 'closed'])>{{ \App\Models\ChurchNeed::STATUSES[$need->status] }}</span>
                    </summary>
                    <form method="POST" action="{{ route('admin.church-needs.update', $need) }}" class="form" enctype="multipart/form-data">
                        @csrf @method('PUT')
                        @include('admin.partials.church-need-fields')
                        <div class="actions">
                            <button type="submit" class="btn btn--navy btn--sm">Save</button>
                            <button type="submit" form="del-need-{{ $need->id }}" class="btn btn--ghost btn--sm">Remove</button>
                        </div>
                    </form>
                    <form id="del-need-{{ $need->id }}" method="POST" action="{{ route('admin.church-needs.destroy', $need) }}" data-confirm="Remove this need from the Give page?">@csrf @method('DELETE')</form>
                </details>
            @empty
                <p class="empty-state">No needs yet. Add one and it shows on the Give page.</p>
            @endforelse
        </section>

        <section class="box side-col">
            <h2>Add a need</h2>
            <form method="POST" action="{{ route('admin.church-needs.store') }}" class="form" enctype="multipart/form-data">
                @csrf
                @include('admin.partials.church-need-fields', ['need' => new \App\Models\ChurchNeed(['status' => 'open', 'fund_id' => $defaultFund])])
                <div><button type="submit" class="btn btn--gold">Add need</button></div>
            </form>
        </section>
    </div>

    <section class="box box--flush" id="offers">
        <div class="box__head">
            <h2>Items offered{{ $filter ? ': '.$filter->title : '' }}</h2>
            @if ($filter)<a href="{{ route('admin.church-needs.index') }}#offers" class="box__link">Show all</a>@endif
        </div>
        @forelse ($pledges as $p)
            <div class="list-item" style="flex-wrap: wrap">
                <span class="list-item__main">
                    <span class="list-item__title">{{ $p->name }} · {{ $p->need->amountOf($p->quantity) }} for {{ $p->need->title }}</span>
                    <span class="list-item__meta">
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $p->phone) }}">{{ $p->phone }}</a>
                        @if ($p->email) · <a href="mailto:{{ $p->email }}">{{ $p->email }}</a>@endif
                        · offered {{ $p->created_at->format('j M, g:i A') }}
                        @if ($p->handler) · {{ \Illuminate\Support\Str::lower(\App\Models\ChurchNeedPledge::STATUSES[$p->status]) }} by {{ $p->handler->name }}, {{ $p->handled_at->format('j M') }}@endif
                    </span>
                    @if ($p->message)<span class="report-quote">{{ $p->message }}</span>@endif
                </span>
                <form method="POST" action="{{ route('admin.church-needs.pledge', $p) }}" class="actions">
                    @csrf
                    <label class="sr-only" for="pledge-{{ $p->id }}">Status</label>
                    <select id="pledge-{{ $p->id }}" name="status">
                        @foreach (\App\Models\ChurchNeedPledge::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($p->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn--navy btn--sm">Save</button>
                </form>
            </div>
        @empty
            <p class="empty-state">No items offered yet.</p>
        @endforelse
    </section>
@endsection
