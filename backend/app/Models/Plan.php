<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    /** What each package includes (besides its listing time and photo count). */
    public const LISTS = [
        'free' => ['Interactive property & vehicle map', 'Contact options'],
        'basic' => ['Featured listings', 'Interactive property & vehicle map', 'Contact options'],
        'standard' => ['Featured listings', 'Share on social media', 'Buyer inquiry management', 'Interactive property & vehicle map', 'Contact options'],
        'premium' => ['Professional advertisement', 'Publish on our Facebook page', 'Featured listings', 'Share on social media',
            'Buyer inquiry management', 'Offer & bidding system', 'Interactive property & vehicle map', 'Contact options'],
    ];

    protected $fillable = [
        'key', 'name', 'price', 'days', 'photo_limit', 'ribbon', 'description', 'features',
        'is_featured', 'can_receive_offers', 'can_receive_messages', 'price_alerts', 'can_share', 'sort', 'is_active',
    ];

    protected $casts = [
        'features' => 'array',
        'is_featured' => 'boolean',
        'can_share' => 'boolean',
        'can_receive_offers' => 'boolean',
        'can_receive_messages' => 'boolean',
        'price_alerts' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function isFree(): bool
    {
        return (int) $this->price === 0;
    }

    public function priceLabel(): string
    {
        return $this->price > 0 ? 'Rs. ' . number_format($this->price) : 'Free';
    }

    /** "3 days", "1 month", "2 months": whole months (30 days each) are shown as months. */
    public function durationLabel(): string
    {
        $d = (int) $this->days;
        if ($d >= 30 && $d % 30 === 0) {
            $m = intdiv($d, 30);

            return $m . ' month' . ($m > 1 ? 's' : '');
        }

        return $d . ' day' . ($d > 1 ? 's' : '');
    }

    /**
     * Everything the package includes, as one list. The listing time and photo count come from the
     * package settings (so they follow edits in Admin > Settings); the rest is stored in features.list.
     */
    public function featureList(): array
    {
        $f = $this->features ?? [];
        $extra = $f['list'] ?? array_merge($f['seller'] ?? [], $f['buyer'] ?? [], $f['both'] ?? []);
        // older lists started with their own duration/photo lines
        $extra = array_values(array_filter($extra, fn ($x) => ! preg_match('/website listing$|photo uploads?$/i', $x)));

        return array_merge([
            // "3-day", "1-month", "2-month" (singular before a noun)
            preg_replace('/^(\d+) (day|month)s?$/', '$1-$2', $this->durationLabel()) . ' website listing',
            $this->photo_limit . ' photo upload' . ($this->photo_limit > 1 ? 's' : ''),
        ], $extra);
    }
}
