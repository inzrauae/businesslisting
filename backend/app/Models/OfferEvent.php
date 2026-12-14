<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One time-stamped step in a negotiation (offer, counteroffer, acceptance...). Never edited or deleted. */
class OfferEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['offer_id', 'by', 'action', 'amount', 'created_at'];

    protected $casts = ['amount' => 'integer', 'created_at' => 'datetime'];

    public function offer(): BelongsTo { return $this->belongsTo(Offer::class); }
}
