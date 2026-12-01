@extends('layouts.unit', ['title' => 'Classes', 'active' => 'training'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>Classes</h1>
            <span class="page-head__sub">
                @if ($manages)
                    Run the believers', baptismal, workers in training, SOD and other classes. Teachers take the register; you record the exam results, and passing updates each member's record.
                @else
                    The classes you teach. Open a session to take the register.
                @endif
            </span>
        </div>
        @if ($manages)
            <div class="actions">
                <a href="{{ route('unit.training.courses', $unit) }}" class="btn btn--outline">Courses</a>
                <a href="{{ route('unit.training.create', $unit) }}" class="btn btn--gold"><x-icon name="plus" :size="16" />New class</a>
            </div>
        @endif
    </header>

    @if ($manages && $needs->isNotEmpty())
        <section class="box">
            <div class="box__head"><h2>Who needs what</h2><a href="{{ route('unit.training.needs', $unit) }}" class="box__link">See everyone</a></div>
            <div class="training-needs">
                @foreach ($needs as $n)
                    <a href="{{ route('unit.training.needs', [$unit, 'course' => $n['course']->id]) }}" class="training-need">
                        <span class="training-need__n">{{ $n['count'] }}</span>
                        <span>{{ $n['course']->name }}</span>
                    </a>
                @endforeach
            </div>
            <p class="box__note">Active members who haven't done each class and aren't in one yet: everyone for the baptismal and believers' classes, workers and ministers for workers in training, ministers for SOD and Bible college.</p>
        </section>
    @endif

    <section class="box box--flush">
        <div class="box__head"><h2>Running and coming up</h2></div>
        @forelse ($open as $c)
            @php($next = $c->nextSession())
            <a href="{{ route('unit.training.show', [$unit, $c]) }}" class="list-item" style="color: var(--ink)">
                <span class="list-item__main">
                    <span class="list-item__title">{{ $c->title }}</span>
                    <span class="list-item__meta">
                        {{ $c->course->name }} · {{ $c->students_count }} {{ $c->students_count === 1 ? 'student' : 'students' }}
                        @if ($next) · next {{ $next->starts_at->format('D j M, g:i A') }} @endif
                        @if ($c->teachers->isNotEmpty()) · {{ $c->teachers->pluck('name')->join(', ', ' and ') }} @endif
                    </span>
                </span>
                <span @class(['pill', 'pill--live' => $c->status === 'running', 'pill--scheduled' => $c->status === 'planned'])>{{ \App\Models\TrainingClass::STATUSES[$c->status] }}</span>
            </a>
        @empty
            <p class="empty-state">
                @if ($manages) No classes yet. Press "New class" to set one up. @else You're not teaching a class at the moment. @endif
            </p>
        @endforelse
    </section>

    @if ($finished->isNotEmpty())
        <section class="box box--flush">
            <div class="box__head"><h2>Finished</h2></div>
            @foreach ($finished as $c)
                <a href="{{ route('unit.training.show', [$unit, $c]) }}" class="list-item" style="color: var(--ink)">
                    <span class="list-item__main">
                        <span class="list-item__title">{{ $c->title }}</span>
                        <span class="list-item__meta">{{ $c->course->name }} · {{ $c->when() }} · {{ $c->students_count }} {{ $c->students_count === 1 ? 'student' : 'students' }}</span>
                    </span>
                    <span class="pill pill--draft">Finished</span>
                </a>
            @endforeach
        </section>
    @endif
@endsection
