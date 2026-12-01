<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One time a course runs: its dates, where and when it meets, its teachers, sessions and students.
 */
#[Fillable(['training_course_id', 'title', 'starts_on', 'ends_on', 'schedule', 'venue', 'online_url', 'notes'])]
class TrainingClass extends Model
{
    public const PLANNED = 'planned';

    public const RUNNING = 'running';

    public const FINISHED = 'finished';

    public const STATUSES = [self::PLANNED => 'Coming up', self::RUNNING => 'Running', self::FINISHED => 'Finished'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /**
     * @return BelongsTo<TrainingCourse, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    /**
     * @return BelongsToMany<Member, $this>
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'training_class_teacher')->orderBy('name');
    }

    /**
     * @return HasMany<TrainingSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class)->orderBy('starts_at');
    }

    /**
     * @return HasMany<TrainingEnrolment, $this>
     */
    public function enrolments(): HasMany
    {
        return $this->hasMany(TrainingEnrolment::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', '!=', self::FINISHED);
    }

    public function isTaughtBy(?Member $member): bool
    {
        return $member !== null && $this->teachers->contains('id', $member->id);
    }

    public function nextSession(): ?TrainingSession
    {
        return $this->sessions->first(fn (TrainingSession $s) => ! $s->cancelled && $s->starts_at->gte(now()->startOfDay()));
    }

    public function when(): string
    {
        return $this->starts_on->format('j M Y').($this->ends_on ? ' – '.$this->ends_on->format('j M Y') : '');
    }
}
