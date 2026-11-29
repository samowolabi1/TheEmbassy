@extends('layouts.admin', ['title' => 'Clear demo data', 'active' => 'settings'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <a href="{{ route('admin.settings.edit') }}" class="box__link">← Settings &amp; roles</a>
            <h1>Clear demo data</h1>
            <span class="page-head__sub">When you're ready to put in the church's own members and content, clear out the made-up demo people and records first.</span>
        </div>
    </header>

    @php
        $demo = $summary['demo'];
        $starter = $summary['starter'];
    @endphp

    @if ($demo === [] && $starter === [])
        <section class="box">
            <h2>Nothing to clear</h2>
            <p class="box__note" style="margin: 0">There's no demo data or example content left. Everything here is the church's own.</p>
        </section>
    @else
        <div class="row">
            <section class="box grow">
                <h2>What will be removed</h2>
                @if ($demo !== [])
                    <ul class="demo-list">
                        @foreach ($demo as $label => $count)
                            <li><span>{{ $label }}</span><strong>{{ number_format($count) }}</strong></li>
                        @endforeach
                    </ul>
                    <p class="box__note" style="margin: 0">With the demo people go everything that belongs to them: their attendance, giving, Crowns, prayer requests, follow-ups, visits, welfare cases, messages, bookings, loans and reviews. Their pictures are deleted too.</p>
                @endif
                @if ($starter !== [])
                    <h3 class="demo-sub">Examples that came with the app (optional)</h3>
                    <ul class="demo-list">
                        @foreach ($starter as $label => $count)
                            <li><span>{{ $label }}</span><strong>{{ number_format($count) }}</strong></li>
                        @endforeach
                    </ul>
                @endif

                <h3 class="demo-sub">What stays</h3>
                <p class="box__note" style="margin: 0">Settings, your staff logins, units, funds, bank accounts, market plans, Bible verses, the home and About pages, and anything you've added yourself.</p>
            </section>

            <section class="box side-col">
                <h2>Clear it</h2>
                <form method="POST" action="{{ route('admin.demo-data.clear') }}" class="form">
                    @csrf
                    @method('DELETE')
                    @if ($starter !== [])
                        <label class="login__remember"><input type="checkbox" name="starter" value="1" checked>Also remove the example announcements, events and blog articles</label>
                    @endif
                    <label class="field">Type CLEAR to confirm
                        <input type="text" name="confirm" autocomplete="off" required pattern="CLEAR" placeholder="CLEAR">
                        @error('confirm') <span class="field-error">{{ $message }}</span> @enderror
                    </label>
                    <button type="submit" class="btn btn--danger-solid">Clear demo data</button>
                    <p class="box__note" style="margin: 0">This can't be undone. Take a backup of the database first if you're not sure.</p>
                </form>
            </section>
        </div>
    @endif
@endsection
