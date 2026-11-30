<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A welfare project such as a Christmas food drive or a back-to-school day.
 */
#[Fillable(['title', 'summary', 'starts_on', 'ends_on', 'status', 'gallery_album_id', 'is_published'])]
class WelfareProject extends Model
{
    public const STATUSES = ['upcoming' => 'Coming up', 'ongoing' => 'On now', 'done' => 'Done'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_published' => 'boolean'];
    }

    /**
     * @return BelongsTo<GalleryAlbum, $this>
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'gallery_album_id');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function thumbUrl(): ?string
    {
        return $this->photo_thumb_path ? Storage::disk('public')->url($this->photo_thumb_path) : $this->photoUrl();
    }

    public function when(): ?string
    {
        if (! $this->starts_on) {
            return null;
        }
        if (! $this->ends_on || $this->ends_on->isSameDay($this->starts_on)) {
            return $this->starts_on->format('j M Y');
        }

        return $this->starts_on->format('j M').' – '.$this->ends_on->format('j M Y');
    }
}
