<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    /** What each package includes (besides its listing time and photo count). */
    public const LISTS = [
        'free' => ['Interactive property and vehicle map', 'Contact options'],
        'basic' => ['Interactive property and vehicle map', 'Contact options', 'Verified badge', 'Featured listings'],
        'standard' => ['Interactive property and vehicle map', 'Contact options', 'Verified badge', 'Featured listings',
            'Share on social media', 'Buyer inquiry management'],
        'premium' => ['Interactive property and vehicle map', 'Contact options', 'Verified badge', 'Featured listings',
            'Share on social media', 'Buyer inquiry management', 'Offer & negotiation system', 'Professional advertisement',
            'Publish on our Facebook page'],
    ];

    protected $fillable = [
        'key', 'name', 'price', 'agent_commission', 'days', 'photo_limit', 'ribbon', 'description', 'features',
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

    /** "7 days", "1 month", "2 months": whole months (30 days each) are shown as months. */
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

        // "7 days website listing", "1 month website listing", "5 photos" (the client's wording)
        return array_merge([
            $this->durationLabel() . ' website listing',
            $this->photo_limit . ' photo' . ($this->photo_limit > 1 ? 's' : ''),
        ], $extra);
    }
}
