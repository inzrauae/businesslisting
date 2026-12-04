<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'key', 'name', 'price', 'days', 'photo_limit', 'ribbon', 'description', 'features',
        'is_featured', 'can_receive_offers', 'can_receive_messages', 'price_alerts', 'sort', 'is_active',
    ];

    protected $casts = [
        'features' => 'array',
        'is_featured' => 'boolean',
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
}
