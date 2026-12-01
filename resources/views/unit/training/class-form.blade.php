@extends('layouts.unit', ['title' => $class->exists ? 'Edit class' : 'New class', 'active' => 'training'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>{{ $class->exists ? 'Edit '.$class->title : 'New class' }}</h1>
            <span class="page-head__sub">{{ $class->exists ? 'Change the details, teachers or dates.' : 'One run of a course: when and where it meets, and who teaches it. Students are added on the next page.' }}</span>
        </div>
    </header>

    <section class="box">
        <form method="POST" action="{{ $class->exists ? route('unit.training.update', [$unit, $class]) : route('unit.training.store', $unit) }}" class="form" data-class-form>
            @csrf
            @if ($class->exists) @method('PUT') @endif
            <div class="form-row">
                <label class="field">Course
                    <select name="training_course_id" required data-course>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" data-name="{{ $course->name }}" @selected((int) old('training_course_id', $class->training_course_id) === $course->id)>{{ $course->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Name of this class
                    <input type="text" name="title" value="{{ old('title', $class->title) }}" required maxlength="120" placeholder="e.g. Believers' class, January 2027" data-title>
                    @error('title') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </div>
            <div class="form-row">
                <label class="field">Starts
                    <input type="date" name="starts_on" value="{{ old('starts_on', $class->starts_on?->toDateString()) }}" required>
                </label>
                <label class="field">Ends (optional)
                    <input type="date" name="ends_on" value="{{ old('ends_on', $class->ends_on?->toDateString()) }}">
                    @error('ends_on') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            </div>
            <div class="form-row">
                <label class="field">When it meets (optional)
                    <input type="text" name="schedule" value="{{ old('schedule', $class->schedule) }}" maxlength="120" placeholder="e.g. Sundays after service, 1:30 PM">
                </label>
                <label class="field">Where (optional)
                    <input type="text" name="venue" value="{{ old('venue', $class->venue) }}" maxlength="120" placeholder="e.g. Church annex">
                </label>
            </div>
            <label class="field">Link to join online (optional)
                <input type="url" name="online_url" value="{{ old('online_url', $class->online_url) }}" maxlength="255" placeholder="https://">
                @error('online_url') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            @unless ($class->exists)
                <fieldset class="training-q">
                    <legend>Sessions</legend>
                    <p class="box__note" style="margin: 0 0 8px">Make a session each week from the start date. You can move, rename or cancel any of them later.</p>
                    <div class="form-row">
                        <label class="field">How many weeks
                            <input type="number" name="sessions" min="0" max="52" value="{{ old('sessions', 6) }}">
                        </label>
                        <label class="field">Time
                            <input type="time" name="first_time" value="{{ old('first_time', '13:30') }}">
                        </label>
                    </div>
                </fieldset>
            @endunless

            <fieldset class="training-q">
                <legend>Teachers (from the Training unit)</legend>
                @if ($teachers->isEmpty())
                    <p class="box__note" style="margin: 0">No one is in the Training unit yet. Add teachers to the unit, then choose them here.</p>
                @else
                    <div class="choices">
                        @foreach ($teachers as $t)
                            <label class="choice"><input type="checkbox" name="teachers[]" value="{{ $t->id }}" @checked(in_array($t->id, old('teachers', $chosen)))><span>{{ $t->name }}</span></label>
                        @endforeach
                    </div>
                @endif
            </fieldset>

            <label class="field">Notes for the team (optional)
                <textarea name="notes" maxlength="2000" rows="3">{{ old('notes', $class->notes) }}</textarea>
            </label>
            <div class="actions">
                <button type="submit" class="btn btn--gold">{{ $class->exists ? 'Save class' : 'Set up class' }}</button>
                <a href="{{ $class->exists ? route('unit.training.show', [$unit, $class]) : route('unit.training.index', $unit) }}" class="btn btn--outline">Cancel</a>
            </div>
        </form>
    </section>

    <script>
        // Suggest a name from the course and start month until the HOD types their own.
        (() => {
            const form = document.querySelector('[data-class-form]');
            const title = form.querySelector('[data-title]');
            const course = form.querySelector('[data-course]');
            const start = form.querySelector('input[name=starts_on]');
            let typed = title.value !== '';
            title.addEventListener('input', () => { typed = true; });
            const suggest = () => {
                if (typed) return;
                const name = course.selectedOptions[0]?.dataset.name || '';
                const d = start.value ? new Date(start.value + 'T00:00') : null;
                title.value = name + (d ? ', ' + d.toLocaleString('en-GB', { month: 'long', year: 'numeric' }) : '');
            };
            course.addEventListener('change', suggest);
            start.addEventListener('change', suggest);
            suggest();
        })();
    </script>
@endsection
