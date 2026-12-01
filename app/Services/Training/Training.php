<?php

namespace App\Services\Training;

use App\Mail\ReminderMail;
use App\Models\Member;
use App\Models\PushSubscription;
use App\Models\TrainingClass;
use App\Models\TrainingEnrolment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Messaging\Reminders;
use App\Services\Messaging\WebPush;
use App\Services\Messaging\WhatsApp;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

use function Illuminate\Support\defer;

/**
 * The Training unit's work: putting people in a class, the register, and results. Passing a
 * built-in course sets that record on the member (the exam itself happens outside the app).
 */
class Training
{
    public function __construct(private WebPush $push, private Reminders $reminders, private WhatsApp $whatsapp) {}

    /**
     * Put members in a class and let them know. Returns how many were added.
     *
     * @param  iterable<int>  $memberIds
     */
    public function enrol(TrainingClass $class, iterable $memberIds, User $by): int
    {
        $added = 0;
        $members = Member::whereIn('id', collect($memberIds)->map(fn ($id) => (int) $id))->where('status', Member::ACTIVE)->get();
        foreach ($members as $member) {
            $enrolment = TrainingEnrolment::firstOrNew(['training_class_id' => $class->id, 'member_id' => $member->id]);
            if ($enrolment->exists && $enrolment->status !== TrainingEnrolment::WITHDRAWN) {
                continue;
            }
            $enrolment->fill(['status' => TrainingEnrolment::ENROLLED, 'added_by' => $by->id, 'decided_by' => null, 'decided_at' => null, 'result_note' => null])->save();
            $added++;
            $class->loadMissing('sessions');
            $first = $class->nextSession();
            $this->tell($member, 'You\'re in the '.$class->course->name,
                'You\'ve been added to '.$class->title.($first ? ', starting '.$first->starts_at->format('D j M, g:i A') : ', starting '.$class->starts_on->format('D j M')).($class->venue ? ' at '.$class->venue : '').'. See the dates in My classes.',
                'Open My classes');
        }

        return $added;
    }

    /**
     * Record results. Passing sets the course's record on the member; changing a pass back puts
     * the record as it was before.
     *
     * @param  Collection<int, TrainingEnrolment>  $enrolments
     */
    public function decide(Collection $enrolments, string $status, ?string $note, User $by): int
    {
        $changed = 0;
        foreach ($enrolments as $enrolment) {
            if ($enrolment->status === $status && ($note === null || $note === $enrolment->result_note)) {
                continue;
            }
            $milestone = $enrolment->trainingClass->course->milestone;
            $member = $enrolment->member;
            $wasPassed = $enrolment->status === TrainingEnrolment::PASSED;

            DB::transaction(function () use ($enrolment, $status, $note, $by, $milestone, $member, $wasPassed) {
                if ($milestone && $status === TrainingEnrolment::PASSED && ! $wasPassed) {
                    $enrolment->milestone_before = (bool) $member->{$milestone};
                    $member->forceFill([$milestone => true])->save();
                } elseif ($milestone && $wasPassed && $status !== TrainingEnrolment::PASSED) {
                    $member->forceFill([$milestone => (bool) $enrolment->milestone_before])->save();
                    $enrolment->milestone_before = null;
                }
                $enrolment->fill(['status' => $status, 'result_note' => $note, 'decided_by' => $by->id, 'decided_at' => now()])->save();
            });
            $changed++;

            if ($status === TrainingEnrolment::PASSED && ! $wasPassed) {
                $this->tell($member, 'Congratulations!', 'You passed the '.$enrolment->trainingClass->course->name.'. It\'s now on your record. Well done, and God bless you.', 'See My classes');
            }
        }

        return $changed;
    }

    /**
     * Save a session's register: exactly these members were there.
     *
     * @param  array<int>  $presentIds
     */
    public function register(TrainingSession $session, array $presentIds, User $by): void
    {
        $inClass = $session->trainingClass->enrolments()->where('status', '!=', TrainingEnrolment::WITHDRAWN)->pluck('member_id');
        $ids = $inClass->intersect(array_map('intval', $presentIds))->values();
        $session->present()->sync($ids->mapWithKeys(fn ($id) => [$id => ['marked_by' => $by->id]])->all());
    }

    /**
     * A class's register as a grid: the sessions held so far, and for each student which of them
     * they came to.
     *
     * @return array{sessions: Collection<int, TrainingSession>, rows: Collection<int, array{enrolment: TrainingEnrolment, came: array<int, bool>, attended: int, rate: ?float}>}
     */
    public function grid(TrainingClass $class): array
    {
        $sessions = $class->sessions()->where('cancelled', false)->where('starts_at', '<=', now())->with('present:id')->get();
        $rows = $class->enrolments()->where('status', '!=', TrainingEnrolment::WITHDRAWN)->with('member')->get()
            ->sortBy(fn ($e) => $e->member->name)->values()
            ->map(function (TrainingEnrolment $e) use ($sessions) {
                $came = $sessions->mapWithKeys(fn ($s) => [$s->id => $s->present->contains('id', $e->member_id)])->all();
                $attended = count(array_filter($came));

                return ['enrolment' => $e, 'came' => $came, 'attended' => $attended, 'rate' => $sessions->count() ? $attended / $sessions->count() : null];
            });

        return ['sessions' => $sessions, 'rows' => $rows];
    }

    /**
     * The grid as an Excel workbook: a summary, then the register.
     *
     * @return list<array<string, mixed>>
     */
    public function gridSheets(TrainingClass $class): array
    {
        ['sessions' => $sessions, 'rows' => $rows] = $this->grid($class);
        $rates = $rows->pluck('rate')->filter(fn ($r) => $r !== null);

        return [
            ['name' => 'Summary', 'title' => [config('church.name').': '.$class->title, $class->course->name.' · '.$class->when().' · made '.now()->format('j M Y, g:i A'), ''], 'pairs' => [
                ['Teachers', $class->teachers->pluck('name')->join(', ') ?: 'None set'],
                ['Students', $rows->count()],
                ['Sessions held so far', $sessions->count()],
                ['Average attendance', $rates->isNotEmpty() ? $rates->avg() : null, 'percent'],
                ['At every session', $rows->filter(fn ($r) => $sessions->isNotEmpty() && $r['attended'] === $sessions->count())->count()],
                ['At fewer than half', $rows->filter(fn ($r) => $sessions->isNotEmpty() && $sessions->count() > $r['attended'] * 2)->count()],
            ]],
            ['name' => 'Register', 'columns' => [['Name'], ['Phone'], ...$sessions->map(fn ($s) => [$s->starts_at->format('j M')])->all(), ['Attended', 'int'], ['Held', 'int'], ['Attendance', 'percent'], ['Result']],
                'rows' => $rows->map(fn ($r) => [$r['enrolment']->member->name, $r['enrolment']->member->phone, ...array_map(fn ($c) => $c ? '✓' : '', array_values($r['came'])),
                    $r['attended'], $sessions->count(), $r['rate'], $r['enrolment']->statusLabel()])->all()],
            ['name' => 'Sessions', 'columns' => [['Date', 'date'], ['Time'], ['Topic'], ['Present', 'int'], ['Absent', 'int']],
                'rows' => $sessions->map(fn ($s) => [$s->starts_at->toDateString(), $s->starts_at->format('g:i A'), $s->topic,
                    $rows->filter(fn ($r) => $r['came'][$s->id] ?? false)->count(), $rows->reject(fn ($r) => $r['came'][$s->id] ?? false)->count()])->all()],
        ];
    }

    /**
     * Messages go out once the page has been sent, so adding a whole class doesn't keep the HOD waiting.
     */
    private function tell(Member $member, string $title, string $body, string $button): void
    {
        defer(fn () => $this->send($member, $title, $body, $button));
    }

    private function send(Member $member, string $title, string $body, string $button): void
    {
        $url = route('account.classes');
        $member->loadMissing('user');
        if ($member->user) {
            $subscriptions = PushSubscription::where('user_id', $member->user_id)->get();
            if ($subscriptions->isNotEmpty() && $this->push->configured()) {
                $this->push->send($subscriptions, ['title' => $title, 'body' => $body, 'url' => $url, 'tag' => 'training']);
            }
        }
        $email = $member->user?->email ?? $member->email;
        if ($email) {
            $this->reminders->mail($email, new ReminderMail($title, $body, $url, $button));
        }
        if ($member->phone) {
            $this->whatsapp->send([$member->phone], $title, $body, $url);
        }
    }
}
