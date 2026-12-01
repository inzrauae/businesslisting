<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingPhoto extends Model
{
    protected $fillable = ['listing_id', 'path', 'thumb_path', 'sort'];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function url(): string
    {
        return self::toUrl($this->path);
    }

    public function thumbUrl(): string
    {
        return self::toUrl($this->thumb_path ?: $this->path);
    }

    /** Demo data stores full URLs; uploads store paths relative to public/. */
    public static function toUrl(string $path): string
    {
        return str_starts_with($path, 'http') ? $path : asset($path);
    }
}
