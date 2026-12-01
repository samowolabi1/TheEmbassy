<?php

namespace App\Http\Controllers\Unit;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\TrainingClass;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrolment;
use App\Models\TrainingSession;
use App\Models\Unit;
use App\Services\Reports\Reports;
use App\Services\Training\Training;
use App\Support\Xlsx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The Training unit's area. The HOD and assistant run courses and classes, put people in them and
 * record results; teachers (the unit's members) take the register for the classes they teach.
 */
class TrainingController extends Controller
{
    public function __construct(private Training $training) {}

    public function index(Request $request, Unit $unit): View
    {
        $manages = Gate::allows('manage-training', $unit);
        $me = $request->user()->member;
        $classes = TrainingClass::with(['course', 'teachers', 'sessions'])->withCount(['enrolments as students_count' => fn ($q) => $q->where('status', '!=', TrainingEnrolment::WITHDRAWN)])
            ->when(! $manages, fn ($q) => $q->whereHas('teachers', fn ($t) => $t->whereKey($me?->id)))
            ->orderByRaw("case status when 'running' then 0 when 'planned' then 1 else 2 end")->orderByDesc('starts_on')->get();

        return view('unit.training.index', [
            'unit' => $unit,
            'manages' => $manages,
            'open' => $classes->where('status', '!=', TrainingClass::FINISHED)->values(),
            'finished' => $classes->where('status', TrainingClass::FINISHED)->take(12)->values(),
            'needs' => $manages ? TrainingCourse::whereNotNull('milestone')->ordered()->get()->map(fn ($c) => ['course' => $c, 'count' => $c->needing()->count()]) : collect(),
        ]);
    }

    public function courses(Unit $unit): View
    {
        return view('unit.training.courses', [
            'unit' => $unit,
            'courses' => TrainingCourse::withCount('classes')->ordered()->get(),
        ]);
    }

    public function storeCourse(Request $request, Unit $unit): RedirectResponse
    {
        TrainingCourse::create([...$this->course($request), 'position' => 50]);

        return redirect()->route('unit.training.courses', $unit)->with('status', 'Course added.');
    }

    public function updateCourse(Request $request, Unit $unit, TrainingCourse $course): RedirectResponse
    {
        $course->update($this->course($request));

        return redirect()->route('unit.training.courses', $unit)->with('status', 'Course saved.');
    }

    public function create(Request $request, Unit $unit): View
    {
        $course = TrainingCourse::find($request->integer('course')) ?? TrainingCourse::ordered()->first();

        return view('unit.training.class-form', [
            'unit' => $unit,
            'class' => new TrainingClass(['training_course_id' => $course?->id, 'starts_on' => today()->next('Sunday')]),
            'courses' => TrainingCourse::where('is_active', true)->ordered()->get(),
            'teachers' => $unit->members()->where('status', Member::ACTIVE)->orderBy('name')->get(),
            'chosen' => [],
        ]);
    }

    public function store(Request $request, Unit $unit): RedirectResponse
    {
        $data = $this->classData($request);
        $class = TrainingClass::create($data['class']);
        $class->forceFill(['created_by' => $request->user()->id])->save();
        $class->teachers()->sync($data['teachers']);

        // The sessions, once a week from the first one.
        if ($data['sessions'] > 0 && $data['first_at']) {
            for ($i = 0; $i < $data['sessions']; $i++) {
                $class->sessions()->create(['starts_at' => $data['first_at']->copy()->addWeeks($i), 'topic' => null]);
            }
        }

        return redirect()->route('unit.training.show', [$unit, $class])->with('status', 'Class set up. Add the students next.');
    }

    public function edit(Unit $unit, TrainingClass $class): View
    {
        return view('unit.training.class-form', [
            'unit' => $unit,
            'class' => $class,
            'courses' => TrainingCourse::where('is_active', true)->orWhere('id', $class->training_course_id)->ordered()->get(),
            'teachers' => $unit->members()->where('status', Member::ACTIVE)->orderBy('name')->get()->merge($class->teachers)->unique('id')->sortBy('name'),
            'chosen' => $class->teachers->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, Unit $unit, TrainingClass $class): RedirectResponse
    {
        $data = $this->classData($request, $class);
        $class->update($data['class']);
        $class->teachers()->sync($data['teachers']);

        return redirect()->route('unit.training.show', [$unit, $class])->with('status', 'Class saved.');
    }

    public function status(Request $request, Unit $unit, TrainingClass $class): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(TrainingClass::STATUSES))]])['status'];
        $class->forceFill(['status' => $status])->save();

        return back()->with('status', match ($status) {
            TrainingClass::RUNNING => 'The class is running.',
            TrainingClass::FINISHED => 'The class is finished. Anyone still "in class" can be given a result at any time.',
            default => 'The class is back to coming up.',
        });
    }

    public function destroy(Unit $unit, TrainingClass $class): RedirectResponse
    {
        if ($class->enrolments()->whereIn('status', [TrainingEnrolment::PASSED, TrainingEnrolment::NOT_PASSED])->exists()) {
            return back()->withErrors(['class' => 'This class has results, so it stays on record. Mark it finished instead.']);
        }
        $class->delete();

        return redirect()->route('unit.training.index', $unit)->with('status', 'Class removed.');
    }

    public function show(Request $request, Unit $unit, TrainingClass $class): View
    {
        $this->canSee($request, $unit, $class);
        $class->load(['course', 'teachers', 'sessions.present']);
        $enrolments = $class->enrolments()->with('member')->get()->sortBy(fn ($e) => [$e->status === TrainingEnrolment::WITHDRAWN ? 1 : 0, $e->member->name])->values();
        $held = $class->sessions->filter(fn ($s) => ! $s->cancelled && $s->hasHappened());
        $search = trim((string) $request->query('q'));
        $manages = Gate::allows('manage-training', $unit);

        // The session to take the register for: today's, else the last one held, else the next.
        $live = $class->sessions->reject->cancelled;
        $current = $live->first(fn ($x) => $x->starts_at->isToday())
            ?? $live->filter(fn ($x) => $x->hasHappened())->last()
            ?? $live->first();

        return view('unit.training.show', [
            'unit' => $unit,
            'class' => $class,
            'current' => $class->status === TrainingClass::FINISHED ? null : $current,
            'manages' => $manages,
            'enrolments' => $enrolments,
            'attended' => $held->flatMap(fn ($s) => $s->present->pluck('id'))->countBy(),
            'held' => $held->count(),
            'search' => $search,
            'found' => $manages && $search !== '' ? Member::where('status', Member::ACTIVE)
                ->where('name', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%')
                ->whereNotIn('id', $enrolments->where('status', '!=', TrainingEnrolment::WITHDRAWN)->pluck('member_id'))
                ->orderBy('name')->take(20)->get() : collect(),
            'suggested' => $manages && $class->status !== TrainingClass::FINISHED ? $class->course->needing()->orderBy('name')->take(60)->get() : collect(),
        ]);
    }

    public function enrol(Request $request, Unit $unit, TrainingClass $class): RedirectResponse
    {
        $ids = $request->validate(['members' => ['required', 'array', 'min:1'], 'members.*' => ['integer']], ['members.required' => 'Tick at least one person to add.'])['members'];
        $added = $this->training->enrol($class->load('course'), $ids, $request->user());

        return redirect()->route('unit.training.show', [$unit, $class])->with('status', $added === 1 ? '1 person added. They\'ve been told.' : $added.' people added. They\'ve been told.');
    }

    public function results(Request $request, Unit $unit, TrainingClass $class): RedirectResponse
    {
        $data = $request->validate([
            'enrolments' => ['required', 'array', 'min:1'],
            'enrolments.*' => ['integer'],
            'result' => ['required', Rule::in(array_keys(TrainingEnrolment::STATUSES))],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['enrolments.required' => 'Tick the students first.']);

        $enrolments = $class->enrolments()->whereIn('id', $data['enrolments'])->with(['member.user', 'trainingClass.course'])->get();
        $changed = $this->training->decide($enrolments, $data['result'], $data['note'] ?? null, $request->user());

        return back()->with('status', $changed.' '.($changed === 1 ? 'student' : 'students').' marked "'.TrainingEnrolment::STATUSES[$data['result']].'".'
            .($data['result'] === TrainingEnrolment::PASSED && $class->course->milestone ? ' Their records are updated.' : ''));
    }

    public function storeSession(Request $request, Unit $unit, TrainingClass $class): RedirectResponse
    {
        $class->sessions()->create($this->session($request));

        return back()->with('status', 'Session added.');
    }

    public function updateSession(Request $request, Unit $unit, TrainingSession $session): RedirectResponse
    {
        $session->update([...$this->session($request), 'cancelled' => $request->boolean('cancelled')]);

        return back()->with('status', 'Session saved.');
    }

    public function destroySession(Unit $unit, TrainingSession $session): RedirectResponse
    {
        $session->delete();

        return back()->with('status', 'Session removed.');
    }

    public function register(Request $request, Unit $unit, TrainingSession $session): View
    {
        $class = $session->trainingClass;
        $this->canTeach($request, $unit, $class);

        return view('unit.training.register', [
            'unit' => $unit,
            'session' => $session->load('present'),
            'class' => $class->load('course'),
            'students' => $class->enrolments()->where('status', '!=', TrainingEnrolment::WITHDRAWN)->with('member')->get()->sortBy('member.name')->values(),
        ]);
    }

    public function saveRegister(Request $request, Unit $unit, TrainingSession $session): RedirectResponse
    {
        $this->canTeach($request, $unit, $session->trainingClass);
        $present = $request->validate(['present' => ['array'], 'present.*' => ['integer']])['present'] ?? [];
        $this->training->register($session, $present, $request->user());

        return redirect()->route('unit.training.show', [$unit, $session->training_class_id])
            ->with('status', 'Register saved: '.count($present).' present on '.$session->starts_at->format('D j M').'.');
    }

    public function needs(Request $request, Unit $unit): View
    {
        $courses = TrainingCourse::whereNotNull('milestone')->ordered()->get();
        $course = $courses->firstWhere('id', $request->integer('course')) ?? $courses->first();

        return view('unit.training.needs', [
            'unit' => $unit,
            'courses' => $courses->map(fn ($c) => [$c, $c->needing()->count()]),
            'course' => $course,
            'people' => $course?->needing()->with('unit')->orderBy('name')->paginate(50)->withQueryString(),
            'classes' => $course ? $course->classes()->open()->orderBy('starts_on')->get() : collect(),
        ]);
    }

    public function attendance(Request $request, Unit $unit, TrainingClass $class): View
    {
        $this->canSee($request, $unit, $class->loadMissing('teachers'));

        return view('unit.training.attendance', ['unit' => $unit, 'class' => $class->load('course'), ...$this->training->grid($class)]);
    }

    public function attendanceExcel(Request $request, Unit $unit, TrainingClass $class): BinaryFileResponse
    {
        $this->canSee($request, $unit, $class->loadMissing('teachers'));
        abort_unless(Xlsx::available(), 500, 'This server can\'t make Excel files: ask your host to turn on PHP\'s zip extension.');
        $path = Xlsx::write($this->training->gridSheets($class->load('course')), $class->title.' attendance');

        return response()->download($path, Str::slug($class->title).'-attendance.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    /**
     * Every class in the dates chosen: the same workbook as admin › Reports › Training classes,
     * here for the Training HOD, who isn't an administrator.
     */
    public function report(Request $request, Unit $unit, Reports $reports): View|BinaryFileResponse
    {
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        if (! $request->has('download')) {
            return view('unit.training.report', ['unit' => $unit, 'from' => $data['from'] ?? today()->subMonths(3)->startOfMonth()->toDateString(), 'to' => $data['to'] ?? today()->toDateString()]);
        }
        abort_unless(Xlsx::available(), 500, 'This server can\'t make Excel files: ask your host to turn on PHP\'s zip extension.');
        $from = Carbon::parse($data['from'] ?? today()->subMonths(3)->startOfMonth());
        $to = Carbon::parse($data['to'] ?? today());
        if ($from->diffInYears($to) > 5) {
            $from = $to->copy()->subYears(5);
        }
        $path = Xlsx::write($reports->build('training', $from, $to), config('church.short_name').' Training classes');

        return response()->download($path, Str::slug(config('church.short_name').' training classes').'-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    /**
     * Teachers see the classes they teach; the HOD and assistant see them all.
     */
    private function canSee(Request $request, Unit $unit, TrainingClass $class): void
    {
        abort_unless(Gate::allows('manage-training', $unit) || $class->isTaughtBy($request->user()->member), 403);
    }

    private function canTeach(Request $request, Unit $unit, TrainingClass $class): void
    {
        $this->canSee($request, $unit, $class->loadMissing('teachers'));
    }

    /**
     * @return array<string, mixed>
     */
    private function course(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        return [...$data, 'is_active' => $request->boolean('is_active')];
    }

    /**
     * @return array{class: array<string, mixed>, teachers: list<int>, sessions: int, first_at: ?Carbon}
     */
    private function classData(Request $request, ?TrainingClass $class = null): array
    {
        $data = $request->validate([
            'training_course_id' => ['required', Rule::exists('training_courses', 'id')],
            'title' => ['required', 'string', 'max:120'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'schedule' => ['nullable', 'string', 'max:120'],
            'venue' => ['nullable', 'string', 'max:120'],
            'online_url' => ['nullable', 'url:https', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'teachers' => ['array'],
            'teachers.*' => ['integer', Rule::exists('members', 'id')],
            'sessions' => ['nullable', 'integer', 'min:0', 'max:52'],
            'first_time' => ['nullable', 'date_format:H:i'],
        ], ['online_url.url' => 'Use the full https:// link for joining online.']);

        $first = $class === null && ($data['sessions'] ?? 0) > 0
            ? Carbon::parse($data['starts_on'].' '.($data['first_time'] ?? '10:00'))
            : null;

        return [
            'class' => collect($data)->only(['training_course_id', 'title', 'starts_on', 'ends_on', 'schedule', 'venue', 'online_url', 'notes'])->all(),
            'teachers' => array_map('intval', $data['teachers'] ?? []),
            'sessions' => (int) ($data['sessions'] ?? 0),
            'first_at' => $first,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function session(Request $request): array
    {
        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'topic' => ['nullable', 'string', 'max:120'],
        ]);

        return $data;
    }
}
