<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Someone's promise to provide a church need's item themselves.
 */
#[Fillable(['church_need_id', 'user_id', 'name', 'phone', 'email', 'quantity', 'message'])]
class ChurchNeedPledge extends Model
{
    public const STATUSES = ['new' => 'Promised', 'received' => 'Received', 'cancelled' => 'Didn\'t come'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'handled_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<ChurchNeed, $this>
     */
    public function need(): BelongsTo
    {
        return $this->belongsTo(ChurchNeed::class, 'church_need_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
