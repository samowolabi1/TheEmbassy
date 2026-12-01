@extends('layouts.unit', ['title' => 'Courses', 'active' => 'training-courses'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>Courses</h1>
            <span class="page-head__sub">The classes the Training unit runs. The five built in update a member's record when they pass; add others (a marriage class, leadership…) and they're kept on record too.</span>
        </div>
        <div class="actions"><a href="{{ route('unit.training.index', $unit) }}" class="btn btn--outline">Back to classes</a></div>
    </header>

    <div class="row">
        <section class="box box--flush grow">
            @foreach ($courses as $course)
                <details class="list-item list-item--edit">
                    <summary>
                        <span class="list-item__main">
                            <span class="list-item__title">{{ $course->name }}</span>
                            <span class="list-item__meta">{{ $course->classes_count }} {{ $course->classes_count === 1 ? 'class' : 'classes' }}{{ $course->isBuiltIn() ? ' · updates "'.\App\Models\Member::MILESTONES[$course->milestone].'" on the member' : '' }}</span>
                        </span>
                        @if ($course->isBuiltIn())<span class="pill pill--info">Built in</span>@endif
                        @unless ($course->is_active)<span class="pill pill--draft">Not running</span>@endunless
                    </summary>
                    <form method="POST" action="{{ route('unit.training.courses.update', [$unit, $course]) }}" class="form">
                        @csrf @method('PUT')
                        @include('unit.training.course-fields')
                        <div><button type="submit" class="btn btn--navy btn--sm">Save</button></div>
                    </form>
                </details>
            @endforeach
        </section>
        <section class="box side-col">
            <h2>Add a course</h2>
            <form method="POST" action="{{ route('unit.training.courses.store', $unit) }}" class="form">
                @csrf
                @include('unit.training.course-fields', ['course' => new \App\Models\TrainingCourse(['is_active' => true])])
                <div><button type="submit" class="btn btn--gold">Add course</button></div>
            </form>
        </section>
    </div>
@endsection
