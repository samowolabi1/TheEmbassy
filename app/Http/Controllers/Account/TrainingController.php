<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\TrainingEnrolment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A member's classes: what they've done, what their rank still needs, and the classes they're in.
 */
class TrainingController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member, 404);
        $enrolments = $member->trainingEnrolments()->with(['trainingClass.course', 'trainingClass.sessions', 'trainingClass.teachers'])->latest()->get();
        $passed = $enrolments->where('status', TrainingEnrolment::PASSED);

        $records = collect(Member::MILESTONES)->map(function (string $label, string $key) use ($member, $passed) {
            $class = $passed->first(fn ($e) => $e->trainingClass->course->milestone === $key);

            return ['label' => $label, 'done' => (bool) $member->{$key}, 'class' => $class];
        });
        // What their rank needs that they haven't done and aren't in a class for already.
        $inClassFor = $enrolments->where('status', TrainingEnrolment::ENROLLED)->map(fn ($e) => $e->trainingClass->course->milestone)->filter();
        $needed = collect(Member::REQUIREMENTS[$member->rank] ?? ['baptised', 'believers_class'])
            ->reject(fn ($key) => $member->{$key} || $inClassFor->contains($key))->map(fn ($key) => Member::MILESTONES[$key])->values();

        return view('account.training', [
            'member' => $member,
            'records' => $records,
            'needed' => $needed,
            'current' => $enrolments->where('status', TrainingEnrolment::ENROLLED)->values(),
            'other' => $enrolments->whereIn('status', [TrainingEnrolment::PASSED, TrainingEnrolment::NOT_PASSED])->values(),
        ]);
    }
}
