@extends('layouts.unit', ['title' => 'Who needs what', 'active' => 'training-needs'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>Who needs what</h1>
            <span class="page-head__sub">Active members who haven't done a class and aren't in one yet. Tick people and add them to a class.</span>
        </div>
    </header>

    <nav class="tabs" aria-label="Courses">
        @foreach ($courses as [$c, $count])
            <a href="{{ route('unit.training.needs', [$unit, 'course' => $c->id]) }}" class="tab" @if ($course?->is($c)) aria-current="page" @endif>{{ $c->name }} <span>{{ $count }}</span></a>
        @endforeach
    </nav>

    @if ($course)
        <section class="box box--flush">
            @if ($people->isEmpty())
                <p class="empty-state">Everyone who needs the {{ $course->name }} has done it or is in a class.</p>
            @else
                <form method="POST" action="{{ $classes->isNotEmpty() ? route('unit.training.enrol', [$unit, $classes->first()]) : '#' }}" data-needs-form>
                    @csrf
                    <div class="training-needs-bar">
                        @if ($classes->isEmpty())
                            <span class="box__note" style="margin: 0">There's no {{ $course->name }} coming up. <a href="{{ route('unit.training.create', [$unit, 'course' => $course->id]) }}">Set one up</a>, then add people from here.</span>
                        @else
                            <label class="field">Add the ticked people to
                                <select data-needs-class>
                                    @foreach ($classes as $c)
                                        <option value="{{ route('unit.training.enrol', [$unit, $c]) }}">{{ $c->title }} ({{ \App\Models\TrainingClass::STATUSES[$c->status] }})</option>
                                    @endforeach
                                </select>
                            </label>
                            <button type="submit" class="btn btn--gold btn--sm">Add to class</button>
                        @endif
                    </div>
                    @foreach ($people as $m)
                        <label class="list-item training-student">
                            @if ($classes->isNotEmpty())<input type="checkbox" name="members[]" value="{{ $m->id }}" aria-label="Choose {{ $m->name }}">@endif
                            <span class="list-item__main">
                                <span class="list-item__title">{{ $m->name }}</span>
                                <span class="list-item__meta">{{ $m->rankLabel() }}{{ $m->unit ? ' · '.$m->unit->name : '' }}{{ $m->joined_on ? ' · joined '.$m->joined_on->format('M Y') : '' }}</span>
                            </span>
                        </label>
                    @endforeach
                </form>
                @include('admin.partials.pager', ['paginator' => $people])
                <script>
                    (() => {
                        const form = document.querySelector('[data-needs-form]');
                        const pick = form?.querySelector('[data-needs-class]');
                        pick?.addEventListener('change', () => { form.action = pick.value; });
                    })();
                </script>
            @endif
        </section>
    @endif
@endsection
