<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Something the church itself needs (chairs, a generator, roof repairs), shown on the Give page.
 * Money given online towards it is linked to it; people can also promise the item itself.
 */
#[Fillable(['title', 'description', 'fund_id', 'target', 'received_offline', 'accepts_items', 'quantity', 'unit', 'status', 'position'])]
class ChurchNeed extends Model
{
    public const STATUSES = ['open' => 'Open', 'met' => 'Met, thank you', 'closed' => 'Closed'];

    protected function casts(): array
    {
        return ['target' => 'integer', 'received_offline' => 'integer', 'accepts_items' => 'boolean', 'quantity' => 'integer'];
    }

    /**
     * @return BelongsTo<Fund, $this>
     */
    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    /**
     * @return HasMany<Gift, $this>
     */
    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class);
    }

    /**
     * @return HasMany<ChurchNeedPledge, $this>
     */
    public function pledges(): HasMany
    {
        return $this->hasMany(ChurchNeedPledge::class);
    }

    /**
     * Open needs first, then the ones met (so people see what their giving did).
     */
    public function scopeShowing(Builder $query): void
    {
        $query->whereIn('status', ['open', 'met'])->orderByRaw("status = 'met'")->orderBy('position')->latest('id');
    }

    /**
     * Paid online gifts plus what came by cash or transfer, in kobo.
     */
    public function raised(): int
    {
        return (int) $this->gifts()->where('status', Gift::PAID)->sum('amount') + $this->received_offline;
    }

    public function percent(): int
    {
        return $this->target ? min(100, (int) floor($this->raised() * 100 / $this->target)) : 0;
    }

    /**
     * Items already brought, and promised but not here yet.
     */
    public function itemsReceived(): int
    {
        return (int) $this->pledges()->where('status', 'received')->sum('quantity');
    }

    public function itemsPromised(): int
    {
        return (int) $this->pledges()->where('status', 'new')->sum('quantity');
    }

    /**
     * How many more are wanted, counting promises; null when no number is set.
     */
    public function itemsStillNeeded(): ?int
    {
        return $this->quantity ? max(0, $this->quantity - $this->itemsReceived() - $this->itemsPromised()) : null;
    }

    public function amountOf(int $n): string
    {
        return $n.($this->unit ? ' '.$this->unit : '');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function thumbUrl(): ?string
    {
        return $this->photo_thumb_path ? Storage::disk('public')->url($this->photo_thumb_path) : $this->photoUrl();
    }
}
