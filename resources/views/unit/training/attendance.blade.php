@extends('layouts.unit', ['title' => 'Attendance: '.$class->title, 'active' => 'training'])

@section('content')
    @php
        $rates = $rows->pluck('rate')->filter(fn ($r) => $r !== null);
        $average = $rates->isNotEmpty() ? (int) round($rates->avg() * 100) : null;
    @endphp
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <span class="page-head__sub"><a href="{{ route('unit.training.show', [$unit, $class]) }}">{{ $class->title }}</a></span>
            <h1>Attendance</h1>
            <span class="page-head__sub">Sessions held so far. ✓ came, · didn't. Attendance doesn't decide results; the exam does.</span>
        </div>
        <div class="actions">
            <a href="{{ route('unit.training.attendance.excel', [$unit, $class]) }}" class="btn btn--gold">Download (Excel)</a>
        </div>
    </header>

    <div class="stats">
        <div class="stat-tile stat-tile--navy"><span class="stat-tile__label">Average attendance</span><span class="stat-tile__num">{{ $average === null ? '—' : $average.'%' }}</span><span class="stat-tile__foot">{{ $rows->count() }} {{ $rows->count() === 1 ? 'student' : 'students' }}</span></div>
        <div class="stat-tile"><span class="stat-tile__label">Sessions held</span><span class="stat-tile__num">{{ $sessions->count() }}</span><span class="stat-tile__foot">{{ $class->sessions()->where('cancelled', false)->where('starts_at', '>', now())->count() }} still to come</span></div>
        <div class="stat-tile"><span class="stat-tile__label">At fewer than half</span><span class="stat-tile__num">{{ $sessions->isEmpty() ? 0 : $rows->filter(fn ($r) => $r['attended'] * 2 < $sessions->count())->count() }}</span><span class="stat-tile__foot">worth a call</span></div>
    </div>

    <section class="box box--flush">
        @if ($sessions->isEmpty() || $rows->isEmpty())
            <p class="empty-state">{{ $rows->isEmpty() ? 'No students in this class yet.' : 'No sessions have been held yet.' }}</p>
        @else
            <div class="table-wrap">
                <table class="table attendance-grid">
                    <thead>
                        <tr>
                            <th>STUDENT</th>
                            @foreach ($sessions as $s)<th class="num" title="{{ $s->topic }}">{{ $s->starts_at->format('j/n') }}</th>@endforeach
                            <th class="num">CAME</th>
                            <th class="num">RATE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            @php($pct = $r['rate'] === null ? null : (int) round($r['rate'] * 100))
                            <tr>
                                <td style="font-weight: 700; white-space: nowrap">{{ $r['enrolment']->member->name }}</td>
                                @foreach ($r['came'] as $came)<td class="num">{!! $came ? '<span style="color: var(--ok); font-weight: 800">✓</span>' : '<span style="color: var(--slate)">·</span>' !!}</td>@endforeach
                                <td class="num">{{ $r['attended'] }}/{{ $sessions->count() }}</td>
                                <td class="num" @style(['color: #a6531a; font-weight: 800' => $pct !== null && $pct < 50])>{{ $pct === null ? '—' : $pct.'%' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td style="font-weight: 800">Present</td>
                            @foreach ($sessions as $s)<td class="num" style="font-weight: 800">{{ $rows->filter(fn ($r) => $r['came'][$s->id] ?? false)->count() }}</td>@endforeach
                            <td></td><td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>
@endsection
