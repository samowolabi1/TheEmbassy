@extends('layouts.unit', ['title' => $class->title, 'active' => 'training'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <span class="page-head__sub"><a href="{{ route('unit.training.index', $unit) }}">Classes</a> · {{ $class->course->name }}</span>
            <h1>{{ $class->title }}</h1>
            <span class="page-head__sub">
                {{ $class->when() }}@if ($class->schedule) · {{ $class->schedule }}@endif @if ($class->venue) · {{ $class->venue }}@endif
                @if ($class->teachers->isNotEmpty()) · taught by {{ $class->teachers->pluck('name')->join(', ', ' and ') }}@endif
            </span>
        </div>
        <a href="{{ route('unit.training.attendance', [$unit, $class]) }}" class="btn btn--outline">Attendance</a>
        @if ($current)
            <a href="{{ route('unit.training.register', [$unit, $current]) }}" class="btn btn--gold">Take the register: {{ $current->starts_at->isToday() ? 'today' : $current->starts_at->format('D j M') }}</a>
        @endif
        @if ($manages)
            <div class="actions">
                <a href="{{ route('unit.training.edit', [$unit, $class]) }}" class="btn btn--outline">Edit</a>
                @foreach ([\App\Models\TrainingClass::RUNNING => 'Start the class', \App\Models\TrainingClass::FINISHED => 'Mark finished'] as $to => $label)
                    @if ($class->status !== $to && ! ($class->status === 'finished' && $to === 'running'))
                        <form method="POST" action="{{ route('unit.training.status', [$unit, $class]) }}" @if ($to === 'finished') data-confirm="Mark this class finished? You can still record results afterwards." @endif>
                            @csrf <input type="hidden" name="status" value="{{ $to }}">
                            <button type="submit" class="btn {{ $to === 'running' ? 'btn--gold' : 'btn--navy' }}">{{ $label }}</button>
                        </form>
                    @endif
                @endforeach
                @if ($class->status === 'finished')
                    <form method="POST" action="{{ route('unit.training.status', [$unit, $class]) }}">@csrf <input type="hidden" name="status" value="running"><button type="submit" class="btn btn--outline">Reopen</button></form>
                @endif
            </div>
        @endif
    </header>

    <div class="row">
        <section class="box box--flush grow">
            <div class="box__head">
                <h2>Students ({{ $enrolments->where('status', '!=', 'withdrawn')->count() }})</h2>
                <span class="box__note" style="margin: 0">{{ $held }} {{ $held === 1 ? 'session' : 'sessions' }} held so far</span>
            </div>
            @if ($enrolments->isEmpty())
                <p class="empty-state">No students yet.@if ($manages) Add them on the right.@endif</p>
            @else
                <form method="POST" action="{{ route('unit.training.results', [$unit, $class]) }}" id="results-form">
                    @csrf
                    @foreach ($enrolments as $e)
                        <label class="list-item training-student" @if ($e->status === 'withdrawn') style="opacity: 0.6" @endif>
                            @if ($manages)<input type="checkbox" name="enrolments[]" value="{{ $e->id }}" aria-label="Choose {{ $e->member->name }}">@endif
                            <span class="list-item__main">
                                <span class="list-item__title">{{ $e->member->name }}</span>
                                <span class="list-item__meta">
                                    Came to {{ $attended[$e->member_id] ?? 0 }} of {{ $held }}
                                    @if ($e->result_note) · "{{ $e->result_note }}" @endif
                                    @if ($e->decided_at && $e->status !== 'enrolled') · {{ $e->decided_at->format('j M Y') }} @endif
                                </span>
                            </span>
                            <span @class(['pill', 'pill--ok' => $e->status === 'passed', 'pill--warn' => $e->status === 'not_passed', 'pill--info' => $e->status === 'enrolled', 'pill--draft' => $e->status === 'withdrawn'])>{{ $e->statusLabel() }}</span>
                        </label>
                    @endforeach
                    @if ($manages)
                        <div class="training-results">
                            <span class="box__note" style="margin: 0">Exam results, for the ticked students:</span>
                            <div class="form-row">
                                <label class="field">Result
                                    <select name="result">
                                        <option value="passed">Passed</option>
                                        <option value="not_passed">Not passed yet</option>
                                        <option value="enrolled">Back to "in class"</option>
                                        <option value="withdrawn">Left the class</option>
                                    </select>
                                </label>
                                <label class="field">Note (optional)
                                    <input type="text" name="note" maxlength="255" placeholder="e.g. Resit in March">
                                </label>
                            </div>
                            <div><button type="submit" class="btn btn--navy btn--sm">Save results</button></div>
                            <p class="box__note" style="margin: 0">Passing {{ $class->course->isBuiltIn() ? 'ticks "'.\App\Models\Member::MILESTONES[$class->course->milestone].'" on the member\'s record and' : '' }} sends them a congratulations message. Changing a pass back puts their record as it was.</p>
                        </div>
                    @endif
                </form>
            @endif
        </section>

        <div class="side-col stack" style="gap: 20px">
            <section class="box box--flush">
                <div class="box__head"><h2>Sessions</h2></div>
                @forelse ($class->sessions as $s)
                    <div class="list-item" style="flex-wrap: wrap">
                        <span class="list-item__main">
                            <span class="list-item__title" @if ($s->cancelled) style="text-decoration: line-through" @endif>{{ $s->starts_at->format('D j M, g:i A') }}</span>
                            <span class="list-item__meta">{{ $s->topic ?: 'No topic yet' }}@if ($s->cancelled) · cancelled @elseif ($s->hasHappened()) · {{ $s->present->count() }} present @endif</span>
                        </span>
                        @unless ($s->cancelled)
                            <a href="{{ route('unit.training.register', [$unit, $s]) }}" class="btn btn--sm {{ $s->hasHappened() || $s->starts_at->isToday() ? 'btn--gold' : 'btn--outline' }}">Register</a>
                        @endunless
                        @if ($manages)
                            <details class="list-item--edit" style="width: 100%">
                                <summary class="btn btn--ghost btn--xs">Change</summary>
                                <form method="POST" action="{{ route('unit.training.sessions.update', [$unit, $s]) }}" class="form" style="padding-top: 8px">
                                    @csrf @method('PUT')
                                    <label class="field">When <input type="datetime-local" name="starts_at" value="{{ $s->starts_at->format('Y-m-d\TH:i') }}" required></label>
                                    <label class="field">Topic <input type="text" name="topic" value="{{ $s->topic }}" maxlength="120"></label>
                                    <label class="login__remember"><input type="checkbox" name="cancelled" value="1" @checked($s->cancelled)>Cancelled</label>
                                    <div class="actions">
                                        <button type="submit" class="btn btn--navy btn--xs">Save</button>
                                        <button type="submit" form="del-session-{{ $s->id }}" class="btn btn--ghost btn--xs">Remove</button>
                                    </div>
                                </form>
                                <form id="del-session-{{ $s->id }}" method="POST" action="{{ route('unit.training.sessions.destroy', [$unit, $s]) }}" data-confirm="Remove this session and its register?">@csrf @method('DELETE')</form>
                            </details>
                        @endif
                    </div>
                @empty
                    <p class="empty-state">No sessions yet.</p>
                @endforelse
                @if ($manages)
                    <form method="POST" action="{{ route('unit.training.sessions.store', [$unit, $class]) }}" class="form" style="padding: 16px 20px">
                        @csrf
                        <div class="form-row">
                            <label class="field">Add a session <input type="datetime-local" name="starts_at" required></label>
                            <label class="field">Topic (optional) <input type="text" name="topic" maxlength="120"></label>
                        </div>
                        <div><button type="submit" class="btn btn--outline btn--sm">Add session</button></div>
                    </form>
                @endif
            </section>

            @if ($manages && $class->status !== 'finished')
                <section class="box">
                    <h2>Add students</h2>
                    <form method="GET" action="{{ route('unit.training.show', [$unit, $class]) }}" class="form">
                        <label class="field">Find a member
                            <input type="search" name="q" value="{{ $search }}" placeholder="Type a name" autocomplete="off">
                        </label>
                    </form>
                    @php($list = $search !== '' ? $found : $suggested)
                    @if ($search !== '' || $suggested->isNotEmpty())
                        <form method="POST" action="{{ route('unit.training.enrol', [$unit, $class]) }}" class="form" style="margin-top: 12px">
                            @csrf
                            <span class="box__note" style="margin: 0">{{ $search !== '' ? 'Members matching "'.$search.'"' : 'Members who still need the '.$class->course->name }}</span>
                            @forelse ($list as $m)
                                <label class="login__remember"><input type="checkbox" name="members[]" value="{{ $m->id }}">{{ $m->name }}<span class="box__note" style="margin: 0"> · {{ $m->rankLabel() }}</span></label>
                            @empty
                                <p class="box__note" style="margin: 0">No one found.</p>
                            @endforelse
                            @if ($list->isNotEmpty())
                                <div><button type="submit" class="btn btn--gold btn--sm">Add to the class</button></div>
                            @endif
                        </form>
                    @endif
                </section>
            @endif

            @if ($class->notes && $manages)
                <section class="box"><h2>Notes</h2><p class="box__note" style="margin: 0">{!! nl2br(e($class->notes)) !!}</p></section>
            @endif
            @if ($manages && $enrolments->whereIn('status', ['passed', 'not_passed'])->isEmpty())
                <form method="POST" action="{{ route('unit.training.destroy', [$unit, $class]) }}" data-confirm="Remove this class, its sessions and its list of students?">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn--ghost btn--sm">Remove this class</button>
                </form>
            @endif
        </div>
    </div>
@endsection
