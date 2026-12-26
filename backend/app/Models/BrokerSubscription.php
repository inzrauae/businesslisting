<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One broker package bought by a user. It is pending until admin records the payment; then it runs
 * from starts_at to ends_at and the broker can post up to ads_limit ads without paying per ad.
 * Rejected ads give their place back; deleted ads still count.
 * agent_id: the Trilink agent who sold it (the ID typed when choosing the package); they earn agent_commission
 * once, in the month the payment is recorded (ads posted from the package earn no per-ad commission).
 */
class BrokerSubscription extends Model
{
    protected $fillable = [
        'user_id', 'agent_id', 'broker_package_id', 'name', 'ads_limit', 'months', 'price', 'agent_commission', 'plan_id',
        'status', 'starts_at', 'ends_at', 'method', 'reference', 'paid_at', 'recorded_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'paid_at' => 'datetime',
        'ads_limit' => 'integer', 'months' => 'integer', 'price' => 'integer', 'agent_commission' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(BrokerPackage::class, 'broker_package_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class)->withTrashed();
    }

    /** Payment reference the broker uses on the bank slip. */
    public function ref(): string
    {
        return 'BR' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function used(): int
    {
        return $this->listings()->where('status', '!=', 'rejected')->count();
    }

    public function remaining(): int
    {
        return max(0, $this->ads_limit - $this->used());
    }

    public function isRunning(): bool
    {
        return $this->status === 'active' && $this->ends_at?->isFuture();
    }

    public function canPost(): bool
    {
        return $this->isRunning() && $this->remaining() > 0;
    }

    /** pending | active | used up | ended | cancelled */
    public function stateLabel(): string
    {
        return match (true) {
            $this->status === 'pending' => 'Waiting for payment',
            $this->status === 'cancelled' => 'Cancelled',
            ! $this->isRunning() => 'Ended',
            $this->remaining() === 0 => 'All ads used',
            default => 'Active',
        };
    }

    /** Start the package after admin records the payment. */
    public function activate(string $method, ?string $reference, ?int $by): void
    {
        $this->forceFill([
            'status' => 'active', 'method' => $method, 'reference' => $reference, 'recorded_by' => $by,
            'paid_at' => now(), 'starts_at' => now(), 'ends_at' => now()->addMonthsNoOverflow($this->months),
            // the agent's commission for this sale, at today's rate (a later rate change doesn't change it)
            'agent_commission' => $this->agent_id ? (int) ($this->package?->agent_commission ?? 0) : null,
        ])->save();
        if ($this->user && $this->user->seller_type === 'owner') {
            $this->user->forceFill(['seller_type' => 'broker'])->save();
        }
    }
}
