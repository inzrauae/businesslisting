<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A buyer's bid on an ad (Premium ads only), with its full history.
 *
 *   pending   – waiting for the seller (accept / reject / counter)
 *   countered – the seller sent a counteroffer; waiting for the buyer (accept it, or offer again)
 *   rejected  – the buyer may offer again only if the seller allowed it (can_revise)
 *   agreed    – Agreement Reached
 *   withdrawn – the buyer took the offer back before the seller answered
 *   closed    – the seller reserved or sold the item to someone else
 */
class Offer extends Model
{
    /** Status names as each side sees them. */
    public const LABELS = [
        'buyer' => [
            'pending' => 'Waiting for the seller', 'countered' => 'Counteroffer received', 'rejected' => 'Rejected by the seller',
            'agreed' => 'Agreement reached', 'withdrawn' => 'Withdrawn', 'closed' => 'Closed by the seller',
        ],
        'seller' => [
            'pending' => 'New offer: please answer', 'countered' => 'Counteroffer sent', 'rejected' => 'Rejected',
            'agreed' => 'Agreement reached', 'withdrawn' => 'Withdrawn by the buyer', 'closed' => 'Closed',
        ],
    ];

    protected $fillable = [
        'listing_id', 'buyer_id', 'buyer_name', 'buyer_phone', 'amount', 'counter_amount',
        'status', 'can_revise', 'seller_seen', 'buyer_seen',
    ];

    protected $casts = [
        'amount' => 'integer',
        'counter_amount' => 'integer',
        'can_revise' => 'boolean',
        'seller_seen' => 'boolean',
        'buyer_seen' => 'boolean',
    ];

    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
    public function buyer(): BelongsTo { return $this->belongsTo(User::class, 'buyer_id'); }
    public function events(): HasMany { return $this->hasMany(OfferEvent::class)->orderBy('id'); }

    /** Add a step to the history. */
    public function log(string $by, string $action, ?int $amount = null): void
    {
        $this->events()->create(['by' => $by, 'action' => $action, 'amount' => $amount, 'created_at' => now()]);
    }

    /** Has the seller answered this offer at any point? (After that the buyer cannot withdraw or edit it.) */
    public function sellerResponded(): bool
    {
        return $this->events()->where('by', 'seller')->exists();
    }

    /** Can the buyer send a (new) amount right now? */
    public function buyerCanOffer(): bool
    {
        return match ($this->status) {
            'countered', 'withdrawn' => true,
            'pending' => ! $this->sellerResponded(),
            'rejected' => $this->can_revise,
            default => false,
        };
    }

    public function toArrayFor(string $side): array
    {
        $l = $this->listing;

        return [
            'id' => $this->id, 'status' => $this->status, 'label' => self::LABELS[$side][$this->status] ?? $this->status,
            'amount' => $this->amount, 'counter' => $this->counter_amount, 'can_revise' => $this->can_revise,
            'ad' => $l?->ref, 'ad_title' => $l?->title, 'asking' => (int) $l?->price, 'per' => $l?->priceSuffix(),
            'reserved' => (bool) $l?->reserved_at, 'ad_status' => $l?->status,
            'buyer' => ['name' => $this->buyer_name, 'phone' => $this->buyer_phone],
            'new' => $side === 'seller' ? ! $this->seller_seen : ! $this->buyer_seen,
            // what this person may do now
            'can' => $side === 'seller'
                ? ($this->status === 'pending' && ! $l?->reserved_at && $l?->status === 'active' ? ['accept', 'reject', 'counter'] : [])
                : array_values(array_filter([
                    $this->status === 'countered' ? 'accept_counter' : null,
                    $this->buyerCanOffer() && $l?->acceptsOffers() ? 'offer' : null,
                    $this->status === 'pending' && ! $this->sellerResponded() ? 'withdraw' : null,
                ])),
            'history' => $this->events->map(fn ($e) => [
                'by' => $e->by, 'action' => $e->action, 'amount' => $e->amount,
                'at' => $e->created_at->format('d M Y, g:i A'),
            ])->values()->all(),
            'updated' => $this->updated_at->diffForHumans(),
        ];
    }
}
