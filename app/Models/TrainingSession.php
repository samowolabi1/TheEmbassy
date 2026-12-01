<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['starts_at', 'topic', 'cancelled'])]
class TrainingSession extends Model
{
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'cancelled' => 'boolean'];
    }

    /**
     * @return BelongsTo<TrainingClass, $this>
     */
    public function trainingClass(): BelongsTo
    {
        return $this->belongsTo(TrainingClass::class);
    }

    /**
     * Students the teacher marked present.
     *
     * @return BelongsToMany<Member, $this>
     */
    public function present(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'training_attendance')->withPivot('marked_by')->withTimestamps();
    }

    public function hasHappened(): bool
    {
        return $this->starts_at->lte(now());
    }
}
