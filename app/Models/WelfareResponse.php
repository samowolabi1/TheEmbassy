<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something someone sent in from the Welfare page: a promise to bring items, a request to
 * become a regular partner, an offer to volunteer, or a message for the team.
 */
#[Fillable(['type', 'name', 'phone', 'email', 'user_id', 'welfare_item_id', 'quantity', 'drop_off_on', 'amount', 'gives', 'areas', 'days', 'message'])]
class WelfareResponse extends Model
{
    public const TYPES = ['pledge' => 'Item pledges', 'partner' => 'Partners', 'volunteer' => 'Volunteers', 'message' => 'Messages'];

    /** What the team can mark each kind as, after "new". */
    public const STATUSES = [
        'pledge' => ['new' => 'Promised', 'received' => 'Received', 'cancelled' => 'Didn\'t come'],
        'partner' => ['new' => 'New', 'active' => 'Active partner', 'paused' => 'Paused'],
        'volunteer' => ['new' => 'New', 'approved' => 'Approved', 'declined' => 'Not now'],
        'message' => ['new' => 'New', 'answered' => 'Answered'],
    ];

    public const GIVES = ['money' => 'Money each month', 'items' => 'Food or items', 'both' => 'Both'];

    public const DAYS = ['weekdays' => 'Weekdays', 'saturdays' => 'Saturdays', 'sundays' => 'Sundays after service', 'evenings' => 'Evenings'];

    protected function casts(): array
    {
        return ['areas' => 'array', 'days' => 'array', 'drop_off_on' => 'date', 'handled_at' => 'datetime', 'amount' => 'integer', 'quantity' => 'integer'];
    }

    /**
     * @return BelongsTo<WelfareItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(WelfareItem::class, 'welfare_item_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->type][$this->status] ?? ucfirst($this->status);
    }
}
