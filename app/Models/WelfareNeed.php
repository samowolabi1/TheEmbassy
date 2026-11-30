<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A need on the Welfare page people can give towards, described without naming anyone
 * ("School fees for five children"). Online gifts made from it count towards it, plus what
 * the team records as given another way.
 */
#[Fillable(['title', 'description', 'target', 'received_offline', 'status', 'position'])]
class WelfareNeed extends Model
{
    public const STATUSES = ['open' => 'Open', 'met' => 'Met, thank you', 'closed' => 'Closed'];

    protected function casts(): array
    {
        return ['target' => 'integer', 'received_offline' => 'integer'];
    }

    /**
     * @return HasMany<Gift, $this>
     */
    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeShowing(Builder $query): void
    {
        $query->whereIn('status', ['open', 'met'])->orderByRaw("status = 'met'")->orderBy('position')->orderBy('id');
    }

    /**
     * Everything towards it so far, in kobo: online gifts that went through, and what came in other ways.
     */
    public function raised(): int
    {
        return (int) $this->gifts()->where('status', Gift::PAID)->sum('amount') + $this->received_offline;
    }

    public function percent(): int
    {
        return $this->target ? min(100, (int) floor($this->raised() * 100 / $this->target)) : 0;
    }
}
