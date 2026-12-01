<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A course the Training unit runs. The five built in (baptismal, believers', workers in training,
 * SOD, Bible college) have a milestone: passing one sets that record on the member.
 */
#[Fillable(['name', 'description', 'is_active', 'position'])]
class TrainingCourse extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return HasMany<TrainingClass, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(TrainingClass::class);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderByRaw('milestone is null')->orderBy('position')->orderBy('name');
    }

    public function isBuiltIn(): bool
    {
        return $this->milestone !== null;
    }

    /**
     * The members who still need this course: everyone active for the believers' and baptismal
     * classes, workers and ministers for workers in training, ministers for SOD and Bible college.
     * Anyone already in one of its classes that hasn't finished is left out. Others courses: none.
     *
     * @return Builder<Member>
     */
    public function needing(): Builder
    {
        $query = Member::query()->where('status', Member::ACTIVE);
        if (! $this->milestone) {
            return $query->whereRaw('1 = 0');
        }
        $query->where(fn ($q) => $q->where($this->milestone, false)->orWhereNull($this->milestone));
        $ranks = match ($this->milestone) {
            'workers_training' => ['worker', 'minister'],
            'sod', 'bible_college' => ['minister'],
            default => null,
        };
        if ($ranks) {
            $query->whereIn('rank', $ranks);
        }

        return $query->whereDoesntHave('trainingEnrolments', fn ($e) => $e->where('status', TrainingEnrolment::ENROLLED)
            ->whereHas('trainingClass', fn ($c) => $c->where('training_course_id', $this->id)->where('status', '!=', TrainingClass::FINISHED)));
    }
}
