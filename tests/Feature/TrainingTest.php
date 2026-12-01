<?php

namespace Tests\Feature;

use App\Mail\ReminderMail;
use App\Models\Member;
use App\Models\TrainingClass;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrolment;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TrainingTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;

    private Member $hod;

    private Member $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->unit = Unit::factory()->create(['name' => 'Training', 'kind' => 'training']);
        $this->hod = Member::factory()->active()->create(['unit_id' => $this->unit->id]);
        $this->teacher = Member::factory()->active()->create(['unit_id' => $this->unit->id]);
        $this->unit->update(['hod_member_id' => $this->hod->id]);
    }

    private function course(string $milestone): TrainingCourse
    {
        return TrainingCourse::where('milestone', $milestone)->firstOrFail();
    }

    private function makeClass(string $milestone = 'believers_class', int $sessions = 4): TrainingClass
    {
        $this->actingAs($this->hod->user)->post(route('unit.training.store', $this->unit), [
            'training_course_id' => $this->course($milestone)->id, 'title' => 'Believers\' class, January', 'starts_on' => today()->subWeeks(2)->toDateString(),
            'schedule' => 'Sundays, 1:30 PM', 'venue' => 'Annex', 'teachers' => [$this->teacher->id], 'sessions' => $sessions, 'first_time' => '13:30',
        ])->assertSessionHasNoErrors();

        return TrainingClass::latest('id')->firstOrFail();
    }

    public function test_the_built_in_courses_and_the_unit_are_ready(): void
    {
        $this->assertSame(['baptised', 'believers_class', 'workers_training', 'sod', 'bible_college'], TrainingCourse::ordered()->pluck('milestone')->all());
        $this->actingAs($this->hod->user)->get(route('unit.training.index', $this->unit))->assertOk()->assertSee('Who needs what')->assertSee('New class');
    }

    public function test_the_hod_sets_up_a_class_adds_people_who_need_it_and_they_are_told(): void
    {
        $new = Member::factory()->active()->create(['believers_class' => false]);
        $done = Member::factory()->active()->create(['believers_class' => true]);
        $class = $this->makeClass();

        $this->assertSame(4, $class->sessions()->count());
        $this->assertSame('13:30', $class->sessions()->first()->starts_at->format('H:i'));
        $this->assertTrue($class->isTaughtBy($this->teacher));

        $needing = $this->course('believers_class')->needing()->pluck('id');
        $this->assertTrue($needing->contains($new->id));
        $this->assertFalse($needing->contains($done->id));

        $this->get(route('unit.training.show', [$this->unit, $class]))->assertSee($new->name);
        $this->post(route('unit.training.enrol', [$this->unit, $class]), ['members' => [$new->id]])->assertSessionHas('status');

        $this->assertSame(TrainingEnrolment::ENROLLED, $class->enrolments()->sole()->status);
        Mail::assertSent(ReminderMail::class, fn ($m) => $m->hasTo($new->user->email) && str_contains($m->render(), 'Believers'));
        // In a class now, so no longer on the "needs" list.
        $this->assertFalse($this->course('believers_class')->needing()->pluck('id')->contains($new->id));
    }

    public function test_workers_training_is_for_workers_and_sod_for_ministers(): void
    {
        $member = Member::factory()->active()->create(['rank' => 'member']);
        $choir = Unit::factory()->create();
        $worker = Member::factory()->active()->create(['unit_id' => $choir->id, 'workers_training' => false]);
        $minister = Member::factory()->active()->create(['unit_id' => $choir->id, 'sod' => false]);
        $minister->forceFill(['rank' => 'minister'])->save();
        $this->assertSame(['member', 'worker', 'minister'], [$member->fresh()->rank, $worker->fresh()->rank, $minister->fresh()->rank]);

        $this->assertEqualsCanonicalizing([$worker->id, $minister->id], $this->course('workers_training')->needing()->whereIn('id', [$member->id, $worker->id, $minister->id])->pluck('id')->all());
        $this->assertSame([$minister->id], $this->course('sod')->needing()->whereIn('id', [$member->id, $worker->id, $minister->id])->pluck('id')->all());
    }

    public function test_the_teacher_takes_the_register_for_their_class_only(): void
    {
        $student = Member::factory()->active()->create();
        $other = Member::factory()->active()->create();
        $class = $this->makeClass();
        $this->post(route('unit.training.enrol', [$this->unit, $class]), ['members' => [$student->id]]);
        $session = $class->sessions()->first();

        $this->actingAs($this->teacher->user)->get(route('unit.training.index', $this->unit))->assertOk()->assertSee($class->title)->assertDontSee('New class');
        $this->get(route('unit.training.register', [$this->unit, $session]))->assertOk()->assertSee($student->name);
        // Someone not in the class can't be marked present.
        $this->post(route('unit.training.register.save', [$this->unit, $session]), ['present' => [$student->id, $other->id]])->assertRedirect();
        $this->assertSame([$student->id], $session->present()->pluck('members.id')->all());
        $this->get(route('unit.training.show', [$this->unit, $class]))->assertOk()->assertSee('Came to 1 of');

        // Teachers can't run the unit: no new classes, results or other people's classes.
        $this->get(route('unit.training.create', $this->unit))->assertForbidden();
        $this->post(route('unit.training.results', [$this->unit, $class]), ['enrolments' => [1], 'result' => 'passed'])->assertForbidden();
        $colleague = Member::factory()->active()->create();
        $this->unit->members()->attach($colleague->id);
        $this->actingAs($colleague->user)->get(route('unit.training.register', [$this->unit, $session]))->assertForbidden();
        $this->actingAs(Member::factory()->active()->create()->user)->get(route('unit.training.index', $this->unit))->assertForbidden();
    }

    public function test_passing_updates_the_record_and_undoing_puts_it_back(): void
    {
        $fresh = Member::factory()->active()->create(['believers_class' => false]);
        $said = Member::factory()->active()->create(['believers_class' => true]);
        $class = $this->makeClass();
        $this->post(route('unit.training.enrol', [$this->unit, $class]), ['members' => [$fresh->id, $said->id]]);
        $ids = $class->enrolments()->pluck('id')->all();

        $this->post(route('unit.training.results', [$this->unit, $class]), ['enrolments' => $ids, 'result' => 'passed'])->assertSessionHas('status');
        $this->assertTrue($fresh->fresh()->believers_class);
        Mail::assertSent(ReminderMail::class, fn ($m) => $m->hasTo($fresh->user->email) && str_contains($m->render(), 'Congratulations'));

        $this->actingAs($fresh->user)->get(route('account.classes'))->assertOk()->assertSee('Passed in Believers&#039; class, January', false);

        $this->actingAs($this->hod->user)->post(route('unit.training.results', [$this->unit, $class]), ['enrolments' => $ids, 'result' => 'not_passed', 'note' => 'Resit in March']);
        $this->assertFalse($fresh->fresh()->believers_class);
        $this->assertTrue($said->fresh()->believers_class, 'What they said themselves stays.');
        $this->assertSame('Resit in March', TrainingEnrolment::firstWhere('member_id', $fresh->id)->result_note);

        // A class with results stays on record.
        $this->delete(route('unit.training.destroy', [$this->unit, $class]))->assertSessionHasErrors('class');
        $this->assertModelExists($class);
    }

    public function test_members_see_their_classes_and_what_their_rank_needs(): void
    {
        $worker = Member::factory()->active()->create(['unit_id' => Unit::factory()->create()->id, 'baptised' => true, 'believers_class' => true, 'workers_training' => false]);
        $class = $this->makeClass('workers_training');
        $this->post(route('unit.training.enrol', [$this->unit, $class]), ['members' => [$worker->id]]);

        $this->actingAs($worker->user)->get(route('account'))->assertSee('My classes')->assertSee('1 on');
        $this->get(route('account.classes'))->assertOk()
            ->assertDontSee('Next for you as a worker')
            ->assertSee($class->title)->assertSee('Annex')->assertSee('Done (from your own answer)');
        $this->actingAs($this->teacher->user)->get(route('account'))->assertSee('Classes I teach');

        $class->forceFill(['status' => TrainingClass::FINISHED])->save();
        $this->actingAs($worker->user)->get(route('account.classes'))->assertSee('Your result will show here');

        // Out of class, what the rank still needs is shown.
        TrainingEnrolment::where('member_id', $worker->id)->update(['status' => TrainingEnrolment::WITHDRAWN]);
        $this->actingAs($worker->user)->get(route('account.classes'))->assertSee('Next for you as a worker')->assertSee('Workers&#039; in training class', false);
    }

    public function test_pastors_can_run_it_and_other_units_have_no_training_area(): void
    {
        $this->actingAs(User::factory()->staff('pastor')->create())->get(route('unit.training.needs', $this->unit))->assertOk();
        $choir = Unit::factory()->create();
        $this->actingAs($this->hod->user)->get(route('unit.training.index', $choir))->assertForbidden();
    }

    /**
     * @return array<string, string> sheet name => sheet xml
     */
    private function sheets(TestResponse $response): array
    {
        $response->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $zip = new \ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $book = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $out = [];
        foreach ($book->sheets->sheet as $sheet) {
            $out[(string) $sheet['name']] = $zip->getFromName('xl/worksheets/sheet'.(count($out) + 1).'.xml');
        }

        return $out;
    }

    public function test_the_attendance_report_for_a_class_and_for_any_dates(): void
    {
        [$ada, $ben] = [Member::factory()->active()->create(['name' => 'Ada Obi']), Member::factory()->active()->create(['name' => 'Ben Udo'])];
        $class = $this->makeClass('believers_class', 4); // started two weeks ago: three sessions held, one to come
        $this->post(route('unit.training.enrol', [$this->unit, $class]), ['members' => [$ada->id, $ben->id]]);
        $held = $class->sessions()->where('starts_at', '<=', now())->get();
        $this->assertCount(3, $held);
        foreach ($held as $i => $session) {
            $this->post(route('unit.training.register.save', [$this->unit, $session]), ['present' => $i === 0 ? [$ada->id, $ben->id] : [$ada->id]]);
        }

        // On screen: Ada came to all three, Ben to one of three.
        $this->get(route('unit.training.attendance', [$this->unit, $class]))->assertOk()
            ->assertSeeInOrder(['Ada Obi', '3/3', '100%'])->assertSeeInOrder(['Ben Udo', '1/3', '33%'])->assertSee('67%');

        // The class's own workbook.
        $sheets = $this->sheets($this->get(route('unit.training.attendance.excel', [$this->unit, $class])));
        $this->assertSame(['Summary', 'Register', 'Sessions'], array_keys($sheets));
        $this->assertStringContainsString('Ben Udo', $sheets['Register']);
        $this->assertStringContainsString('✓', $sheets['Register']);

        // Every class in some dates, from the Training area and from admin › Reports.
        $this->get(route('unit.training.report', $this->unit))->assertOk()->assertSee('Download (Excel)');
        $sheets = $this->sheets($this->get(route('unit.training.report', [$this->unit, 'download' => 1, 'from' => today()->subMonth()->toDateString(), 'to' => today()->toDateString()])));
        $this->assertSame(['Summary', 'Classes', 'Sessions', 'Students'], array_keys($sheets));
        $this->assertStringContainsString('Believers', $sheets['Classes']);
        $this->assertStringContainsString('Ada Obi', $sheets['Students']);
        $this->actingAs(User::factory()->staff('super')->create())->get(route('admin.reports.download', ['report' => 'training']))->assertOk();

        // Teachers see their class's attendance; only the HOD gets the report for any dates.
        $this->actingAs($this->teacher->user)->get(route('unit.training.attendance', [$this->unit, $class]))->assertOk();
        $this->get(route('unit.training.report', $this->unit))->assertForbidden();
        $this->actingAs(Member::factory()->active()->create()->user)->get(route('unit.training.attendance.excel', [$this->unit, $class]))->assertForbidden();
    }
}
