<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\TrainingClass;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrolment;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Demo classes for the Training unit on a local copy (run MemberDemoSeeder first): a believers'
 * class running now with registers taken, a workers' in training class that's finished with
 * results, and a baptismal class coming up. The demo Training HOD (david.afolabi, member24) runs
 * them and a demo teacher (member29) teaches.
 *
 *     php artisan db:seed --class=TrainingDemoSeeder
 *
 * Safe to run again. Refuses to run on a live site. Admin › Clear demo data removes it.
 */
class TrainingDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('The training demo is for local copies only, not a live site.');
        }
        $unit = Unit::where('kind', 'training')->first();
        $members = Member::where('status', Member::ACTIVE)->whereHas('user', fn ($u) => $u->where('email', 'like', '%@demo.test'))->with('user')->orderBy('id')->get();
        if (! $unit || $members->count() < 20) {
            $this->command?->warn('Run MemberDemoSeeder first: the training demo needs the demo members and the Training unit.');

            return;
        }
        $hod = $unit->hod ?? $unit->members()->first();
        $by = $hod?->user ?? User::where('email', 'like', '%@demo.test')->first();
        if (TrainingClass::where('created_by', $by?->id)->exists()) {
            return;
        }
        $teachers = $unit->members()->pluck('members.id');
        $students = $members->reject(fn ($m) => $teachers->contains($m->id))->values();

        // Running now: four of six weeks gone, registers taken.
        $this->make('believers_class', 'Believers\' class, '.today()->subWeeks(4)->format('F Y'), today()->subWeeks(4)->previous('Sunday'), 6, TrainingClass::RUNNING,
            $students->slice(0, 7), $teachers, $by, 'Sundays after service, 1:30 PM', 'Church annex');

        // Finished, with results.
        $this->make('workers_training', 'Workers\' in training, '.today()->subWeeks(14)->format('F Y'), today()->subWeeks(14)->previous('Saturday'), 8, TrainingClass::FINISHED,
            $students->slice(7, 6), $teachers, $by, 'Saturdays, 10 AM', 'Main auditorium', [TrainingEnrolment::PASSED, TrainingEnrolment::PASSED, TrainingEnrolment::PASSED, TrainingEnrolment::PASSED, TrainingEnrolment::NOT_PASSED, TrainingEnrolment::ENROLLED]);

        // Coming up.
        $this->make('baptised', 'Baptismal class, '.today()->addWeeks(3)->format('F Y'), today()->addWeeks(3)->next('Sunday'), 4, TrainingClass::PLANNED,
            $students->slice(13, 4), $teachers, $by, 'Sundays after service, 1:30 PM', 'Church annex');
    }

    private function make(string $milestone, string $title, $start, int $weeks, string $status, $students, $teachers, ?User $by, string $schedule, string $venue, array $results = []): void
    {
        $course = TrainingCourse::where('milestone', $milestone)->firstOrFail();
        $class = TrainingClass::create([
            'training_course_id' => $course->id, 'title' => $title, 'starts_on' => $start, 'ends_on' => $start->copy()->addWeeks($weeks - 1),
            'schedule' => $schedule, 'venue' => $venue,
        ]);
        $class->forceFill(['status' => $status, 'created_by' => $by?->id])->save();
        $class->teachers()->sync($teachers->take(2)->all());

        $sessions = [];
        $topics = ['Welcome and salvation', 'The Bible', 'Prayer', 'The Holy Spirit', 'The church and its ordinances', 'Giving and service', 'Holiness', 'Our calling'];
        for ($i = 0; $i < $weeks; $i++) {
            $sessions[] = $class->sessions()->create(['starts_at' => $start->copy()->addWeeks($i)->setTime($start->isSaturday() ? 10 : 13, $start->isSaturday() ? 0 : 30), 'topic' => $topics[$i] ?? null]);
        }

        foreach ($students->values() as $i => $member) {
            $result = $results[$i] ?? TrainingEnrolment::ENROLLED;
            $enrolment = new TrainingEnrolment(['training_class_id' => $class->id, 'member_id' => $member->id, 'status' => $result, 'added_by' => $by?->id]);
            if ($result !== TrainingEnrolment::ENROLLED) {
                $enrolment->fill(['decided_by' => $by?->id, 'decided_at' => $start->copy()->addWeeks($weeks + 1), 'result_note' => $result === TrainingEnrolment::NOT_PASSED ? 'Resit next term' : null]);
            }
            if ($result === TrainingEnrolment::PASSED) {
                $enrolment->milestone_before = (bool) $member->{$milestone};
                $member->forceFill([$milestone => true])->save();
            } else {
                $member->forceFill([$milestone => false])->save(); // so they show as still needing it
            }
            $enrolment->save();

            // Most came most weeks.
            foreach ($sessions as $s) {
                if ($s->starts_at->isPast() && mt_rand(1, 10) <= ($i === 2 ? 5 : 9)) {
                    $s->present()->attach($member->id, ['marked_by' => $by?->id]);
                }
            }
        }
    }
}
