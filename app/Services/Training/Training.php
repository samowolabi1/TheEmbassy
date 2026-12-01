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

    private function tell(Member $member, string $title, string $body, string $button): void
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
