<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something on the welfare wishlist (rice, school bags, sanitary pads), with how many are
 * needed. People promise to bring some; the team ticks them off when they arrive.
 */
#[Fillable(['name', 'unit', 'needed', 'received_extra', 'urgent', 'is_active', 'position'])]
class WelfareItem extends Model
{
    protected function casts(): array
    {
        return ['urgent' => 'boolean', 'is_active' => 'boolean', 'needed' => 'integer', 'received_extra' => 'integer'];
    }

    /**
     * @return HasMany<WelfareResponse, $this>
     */
    public function pledges(): HasMany
    {
        return $this->hasMany(WelfareResponse::class)->where('type', 'pledge');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeShowing(Builder $query): void
    {
        $query->where('is_active', true)->orderByDesc('urgent')->orderBy('position')->orderBy('name');
    }

    public function received(): int
    {
        return (int) $this->pledges()->where('status', 'received')->sum('quantity') + $this->received_extra;
    }

    /**
     * Promised but not here yet.
     */
    public function promised(): int
    {
        return (int) $this->pledges()->where('status', 'new')->sum('quantity');
    }

    /**
     * How many more are wanted, counting what's promised; null when there's no set number.
     */
    public function stillNeeded(): ?int
    {
        return $this->needed === null ? null : max(0, $this->needed - $this->received() - $this->promised());
    }

    /**
     * "20 bags", "1 carton", or a plain number.
     */
    public function amountOf(int $n): string
    {
        return $n.($this->unit ? ' '.$this->unit : '');
    }
}
