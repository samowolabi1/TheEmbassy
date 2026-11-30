@extends('layouts.unit', ['title' => 'Welfare page', 'active' => 'welfare-page'])

@php($naira = fn (int $kobo) => '₦'.number_format(intdiv($kobo, 100)))

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>Welfare page</h1>
            <span class="page-head__sub">What everyone sees on the church website's Welfare page. Asking for help stays private: members do that from their account.</span>
        </div>
        <div class="actions">
            <a href="{{ route('welfare') }}" class="btn btn--outline" target="_blank" rel="noopener">View the page</a>
            <a href="{{ route('unit.welfare.responses', $unit) }}" class="btn btn--gold">Offers &amp; messages @if ($waiting)<span class="pill pill--gold">{{ $waiting }} new</span>@endif</a>
        </div>
    </header>

    <nav class="tabs" aria-label="Welfare page">
        @foreach (\App\Http\Controllers\Unit\WelfarePageController::TABS as $key => $label)
            <a href="{{ route('unit.welfare.page', [$unit, 'tab' => $key]) }}" class="tab" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'needs')
        <div class="row">
            <section class="box box--flush grow">
                <div class="box__head"><h2>Current needs</h2></div>
                <p class="box__note" style="padding: 0 20px">Describe each need without names or details that could identify anyone. Online gifts to a need are added up for you.</p>
                @forelse ($needs as $need)
                    <details class="list-item list-item--edit">
                        <summary>
                            <span class="list-item__main">
                                <span class="list-item__title">{{ $need->title }}</span>
                                <span class="list-item__meta">{{ $naira($need->raised()) }} given{{ $need->target ? ' of '.$naira($need->target).' ('.$need->percent().'%)' : '' }}</span>
                            </span>
                            <span @class(['pill', 'pill--live' => $need->status === 'open', 'pill--ok' => $need->status === 'met', 'pill--draft' => $need->status === 'closed'])>{{ \App\Models\WelfareNeed::STATUSES[$need->status] }}</span>
                        </summary>
                        <form method="POST" action="{{ route('unit.welfare.needs.update', [$unit, $need]) }}" class="form">
                            @csrf @method('PUT')
                            @include('unit.welfare.need-fields')
                            <div class="actions">
                                <button type="submit" class="btn btn--navy btn--sm">Save</button>
                                <button type="submit" form="del-need-{{ $need->id }}" class="btn btn--ghost btn--sm">Remove</button>
                            </div>
                        </form>
                        <form id="del-need-{{ $need->id }}" method="POST" action="{{ route('unit.welfare.needs.destroy', [$unit, $need]) }}" data-confirm="Remove this need from the page?">@csrf @method('DELETE')</form>
                    </details>
                @empty
                    <p class="empty-state">No needs yet. Add one and it shows on the Welfare page with a Give button.</p>
                @endforelse
            </section>
            <section class="box side-col">
                <h2>Add a need</h2>
                <form method="POST" action="{{ route('unit.welfare.needs.store', $unit) }}" class="form">
                    @csrf
                    @include('unit.welfare.need-fields', ['need' => new \App\Models\WelfareNeed(['status' => 'open'])])
                    <div><button type="submit" class="btn btn--gold">Add need</button></div>
                </form>
                <p class="box__note">Gifts go to {{ $fund?->name ?? 'the welfare fund' }}. @if (! $fund)<strong>No welfare donation fund is set up yet:</strong> ask the finance team to add one, then pick it under Page words.@endif</p>
            </section>
        </div>
    @elseif ($tab === 'items')
        <div class="row">
            <section class="box box--flush grow">
                <div class="box__head"><h2>Items wishlist</h2></div>
                @forelse ($items as $item)
                    <details class="list-item list-item--edit">
                        <summary>
                            <span class="list-item__main">
                                <span class="list-item__title">{{ $item->name }}</span>
                                <span class="list-item__meta">
                                    {{ $item->amountOf($item->received()) }} in{{ $item->needed ? ' of '.$item->amountOf($item->needed) : '' }}
                                    @if ($item->promised()) · {{ $item->amountOf($item->promised()) }} promised @endif
                                </span>
                            </span>
                            @if ($item->waiting)<a href="{{ route('unit.welfare.responses', [$unit, 'type' => 'pledge']) }}" class="pill pill--gold">{{ $item->waiting }} to receive</a>@endif
                            @if ($item->urgent)<span class="pill pill--warn">Urgent</span>@endif
                            @unless ($item->is_active)<span class="pill pill--draft">Hidden</span>@endunless
                        </summary>
                        <form method="POST" action="{{ route('unit.welfare.items.update', [$unit, $item]) }}" class="form">
                            @csrf @method('PUT')
                            @include('unit.welfare.item-fields')
                            <div class="actions">
                                <button type="submit" class="btn btn--navy btn--sm">Save</button>
                                <button type="submit" form="del-item-{{ $item->id }}" class="btn btn--ghost btn--sm">Remove</button>
                            </div>
                        </form>
                        <form id="del-item-{{ $item->id }}" method="POST" action="{{ route('unit.welfare.items.destroy', [$unit, $item]) }}" data-confirm="Remove {{ $item->name }} from the wishlist?">@csrf @method('DELETE')</form>
                    </details>
                @empty
                    <p class="empty-state">No items yet. Add what you need people to bring, such as rice, toiletries or school bags.</p>
                @endforelse
            </section>
            <section class="box side-col">
                <h2>Add an item</h2>
                <form method="POST" action="{{ route('unit.welfare.items.store', $unit) }}" class="form">
                    @csrf
                    @include('unit.welfare.item-fields', ['item' => new \App\Models\WelfareItem])
                    <div><button type="submit" class="btn btn--gold">Add item</button></div>
                </form>
            </section>
        </div>
    @elseif ($tab === 'projects')
        <div class="row">
            <section class="box box--flush grow">
                <div class="box__head"><h2>Projects and outreaches</h2></div>
                @forelse ($projects as $project)
                    <details class="list-item list-item--edit">
                        <summary>
                            <span class="list-item__main">
                                <span class="list-item__title">{{ $project->title }}</span>
                                <span class="list-item__meta">{{ $project->when() ?? 'No date yet' }}{{ $project->album ? ' · album: '.$project->album->title : '' }}</span>
                            </span>
                            <span class="pill {{ $project->status === 'done' ? 'pill--ok' : ($project->status === 'ongoing' ? 'pill--live' : 'pill--info') }}">{{ \App\Models\WelfareProject::STATUSES[$project->status] }}</span>
                            @unless ($project->is_published)<span class="pill pill--draft">Hidden</span>@endunless
                        </summary>
                        <form method="POST" action="{{ route('unit.welfare.projects.update', [$unit, $project]) }}" class="form" enctype="multipart/form-data">
                            @csrf @method('PUT')
                            @if ($project->thumbUrl())<img src="{{ $project->thumbUrl() }}" alt="" style="max-width: 220px; border-radius: 12px">@endif
                            @include('unit.welfare.project-fields')
                            <div class="actions">
                                <button type="submit" class="btn btn--navy btn--sm">Save</button>
                                <button type="submit" form="del-project-{{ $project->id }}" class="btn btn--ghost btn--sm">Remove</button>
                            </div>
                        </form>
                        <form id="del-project-{{ $project->id }}" method="POST" action="{{ route('unit.welfare.projects.destroy', [$unit, $project]) }}" data-confirm="Remove this project?">@csrf @method('DELETE')</form>
                    </details>
                @empty
                    <p class="empty-state">No projects yet. Add outreaches, drives and other projects, past and coming up.</p>
                @endforelse
            </section>
            <section class="box side-col">
                <h2>Add a project</h2>
                <form method="POST" action="{{ route('unit.welfare.projects.store', $unit) }}" class="form" enctype="multipart/form-data">
                    @csrf
                    @include('unit.welfare.project-fields', ['project' => new \App\Models\WelfareProject])
                    <div><button type="submit" class="btn btn--gold">Add project</button></div>
                </form>
            </section>
        </div>
    @else
        <section class="box">
            <form method="POST" action="{{ route('unit.welfare.page.words', $unit) }}" class="form">
                @csrf @method('PUT')
                <h2>Top of the page</h2>
                <label class="field">Headline <input type="text" name="headline" value="{{ old('headline', $c['headline']) }}" required maxlength="120"></label>
                <label class="field">Introduction <textarea name="intro" maxlength="500" rows="2">{{ old('intro', $c['intro']) }}</textarea></label>
                <div class="form-row">
                    <label class="field">Bible verse <input type="text" name="scripture" value="{{ old('scripture', $c['scripture']) }}" maxlength="400"></label>
                    <label class="field">Reference <input type="text" name="scripture_ref" value="{{ old('scripture_ref', $c['scripture_ref']) }}" maxlength="60" placeholder="e.g. Galatians 6:2"></label>
                </div>
                <label class="field">About welfare <textarea name="about" maxlength="3000" rows="5">{{ old('about', $c['about']) }}</textarea></label>

                <h2>How we help</h2>
                @php($help = array_pad((array) $c['how_we_help'], max(8, count((array) $c['how_we_help']) + 2), ['', '']))
                @foreach ($help as $i => [$title, $text])
                    <div class="form-row">
                        <label class="field">Way we help {{ $i + 1 }} <input type="text" name="help_title[]" value="{{ $title }}" maxlength="60"></label>
                        <label class="field">In a sentence <input type="text" name="help_text[]" value="{{ $text }}" maxlength="300"></label>
                    </div>
                @endforeach
                <label class="field">How we decide who gets help <textarea name="how_we_decide" maxlength="1500" rows="4">{{ old('how_we_decide', $c['how_we_decide']) }}</textarea></label>

                <h2>Giving</h2>
                <label class="field">Gifts go to
                    <select name="fund_id">
                        <option value="">{{ $fund && ! ($c['fund_id'] ?? null) ? 'Automatic: '.$fund->name : 'Automatic (a donation fund with "welfare" in its name)' }}</option>
                        @foreach ($funds as $f)
                            <option value="{{ $f->id }}" @selected((int) ($c['fund_id'] ?? 0) === $f->id)>{{ $f->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Donate section <textarea name="donate_intro" maxlength="500" rows="2">{{ old('donate_intro', $c['donate_intro']) }}</textarea></label>

                <h2>Items</h2>
                <label class="field">Items section <textarea name="items_intro" maxlength="500" rows="2">{{ old('items_intro', $c['items_intro']) }}</textarea></label>
                <div class="form-row">
                    <label class="field">We gladly take (one per line) <textarea name="items_accepted" maxlength="1500" rows="5">{{ old('items_accepted', $c['items_accepted']) }}</textarea></label>
                    <label class="field">Please don't bring (one per line) <textarea name="items_not_accepted" maxlength="1500" rows="5">{{ old('items_not_accepted', $c['items_not_accepted']) }}</textarea></label>
                </div>
                <label class="field">Where and when to bring items <input type="text" name="drop_off" value="{{ old('drop_off', $c['drop_off']) }}" maxlength="500"></label>

                <h2>Partners and volunteers</h2>
                <label class="field">Partner section <textarea name="partner_intro" maxlength="800" rows="3">{{ old('partner_intro', $c['partner_intro']) }}</textarea></label>
                <label class="field">Volunteer section <textarea name="volunteer_intro" maxlength="800" rows="3">{{ old('volunteer_intro', $c['volunteer_intro']) }}</textarea></label>
                <label class="field">Ways to volunteer (one per line) <textarea name="volunteer_areas" maxlength="1000" rows="6">{{ old('volunteer_areas', implode("\n", (array) $c['volunteer_areas'])) }}</textarea></label>

                <h2>Contact</h2>
                <div class="form-row">
                    <label class="field">Phone (optional) <input type="tel" name="contact_phone" value="{{ old('contact_phone', $c['contact_phone']) }}" maxlength="40"></label>
                    <label class="field">WhatsApp (optional) <input type="tel" name="contact_whatsapp" value="{{ old('contact_whatsapp', $c['contact_whatsapp']) }}" maxlength="40"></label>
                    <label class="field">Email (optional) <input type="email" name="contact_email" value="{{ old('contact_email', $c['contact_email']) }}" maxlength="255"></label>
                </div>
                <div><button type="submit" class="btn btn--gold">Save the page</button></div>
            </form>
        </section>
    @endif
@endsection
