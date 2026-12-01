<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member in a class, and their result once the HOD records the exam (taken outside the app).
 */
class TrainingEnrolment extends Model
{
    public const ENROLLED = 'enrolled';

    public const PASSED = 'passed';

    public const NOT_PASSED = 'not_passed';

    public const WITHDRAWN = 'withdrawn';

    public const STATUSES = [self::ENROLLED => 'In class', self::PASSED => 'Passed', self::NOT_PASSED => 'Not passed yet', self::WITHDRAWN => 'Left the class'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'milestone_before' => 'boolean'];
    }

    /**
     * @return BelongsTo<TrainingClass, $this>
     */
    public function trainingClass(): BelongsTo
    {
        return $this->belongsTo(TrainingClass::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
