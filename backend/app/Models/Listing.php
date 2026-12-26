<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Listing extends Model
{
    use SoftDeletes;

    public const STATUSES = ['pending', 'active', 'rejected', 'expired', 'sold'];

    /** Facilities the seller can tick when posting. */
    public const FEATURES = [
        'property' => ['Living Room', 'Dining Room', 'Kitchen', 'Water', 'Electricity', 'Telephone', 'Wi-Fi', 'Veranda', 'Garden', 'Rooftop', 'Garage', 'Parking Space'],
        'land' => ['Water', 'Electricity', 'Telephone'],
        'vehicle' => ['Sunroof', 'Alloy Wheels', 'Fog Lights', 'LED Headlights', 'Power Mirrors', 'Power Shutters', 'Reverse Camera', 'Parking Sensors', 'Push Start', 'Cruise Control', 'ABS', 'Airbags'],
    ];

    /** Detail fields a seller fills in, per kind of ad (labels as stored in "details"). */
    public const DETAIL_FIELDS = [
        'vehicle' => ['Make', 'Model', 'Grade', 'Manufacture year', 'Registration year', 'Engine capacity', 'Fuel type', 'Transmission', 'Mileage', 'Condition'],
        'property' => ['Extent', 'Floor area', 'No. of bedrooms', 'No. of bathrooms'],
        'land' => ['Extent', 'Land type'],
    ];

    protected $fillable = [
        'ref', 'user_id', 'agent_id', 'agent_posted', 'agent_plan_id', 'agent_commission', 'broker_subscription_id', 'category_id', 'district_id', 'plan_id', 'deal', 'rent_period', 'town', 'title', 'description',
        'price', 'price_unit', 'reserved_at', 'verified_at', 'negotiable', 'specs', 'details', 'features', 'contact_name', 'contact_phone', 'whatsapp',
        'status', 'rejection_reason', 'published_at', 'first_published_at', 'expires_at', 'views',
    ];

    protected $casts = [
        'specs' => 'array',
        'details' => 'array',
        'features' => 'array',
        'negotiable' => 'boolean',
        'whatsapp' => 'boolean',
        'published_at' => 'datetime',
        'first_published_at' => 'datetime',
        'expires_at' => 'datetime',
        'expiry_reminded_at' => 'datetime',
        'reserved_at' => 'datetime',
        'agent_posted' => 'boolean',
        'verified_at' => 'datetime',
        'price' => 'integer',
    ];

    /** How long before the end date the seller gets the "ends soon" email (short packages get less notice). */
    public function reminderLeadDays(): int
    {
        return ($this->plan?->days ?? 30) >= 14 ? 3 : 1;
    }

    protected static function booted(): void
    {
        // public ad ID: TL + 6 digits, e.g. TL100001 (demo ads use TL901001-TL901018)
        static::creating(function (Listing $l) {
            $l->ref ??= 'TMP' . Str::upper(Str::random(8));
        });
        // a new end date (renewal, upgrade, admin edit) needs a fresh reminder
        static::updating(function (Listing $l) {
            if ($l->isDirty('expires_at') && ! $l->isDirty('expiry_reminded_at')) {
                $l->expiry_reminded_at = null;
            }
        });
        static::created(function (Listing $l) {
            if (str_starts_with($l->ref, 'TMP')) {
                $l->ref = self::refFor($l->id);
                $l->saveQuietly();
            }
        });
    }

    public static function refFor(int $id): string
    {
        return 'TL' . (100000 + $id);
    }

    /* ---------- relations ---------- */
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function agent(): BelongsTo { return $this->belongsTo(Agent::class); }
    public function brokerSubscription(): BelongsTo { return $this->belongsTo(BrokerSubscription::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function district(): BelongsTo { return $this->belongsTo(District::class); }
    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }
    public function photos(): HasMany { return $this->hasMany(ListingPhoto::class)->orderBy('sort'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function inquiries(): HasMany { return $this->hasMany(Inquiry::class); }
    public function offers(): HasMany { return $this->hasMany(Offer::class); }
    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_listings')->withPivot('price_when_saved')->withTimestamps();
    }

    public function getRouteKeyName(): string
    {
        return 'ref';
    }

    /* ---------- scopes ---------- */

    /** Ads the public can see: approved and not expired. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('status', 'active')
            ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Search filters used by the listings page and the API. */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        $type = $f['type'] ?? null;
        if ($type === 'rent') {
            $q->where('deal', 'rent');
            if (in_array($f['group'] ?? null, ['property', 'vehicle'], true)) { // property rentals / vehicle rentals
                $q->whereHas('category', fn ($c) => $c->where('group', $f['group']));
            }
        } elseif (in_array($type, ['property', 'vehicle'], true)) {
            $q->where('deal', 'sale')->whereHas('category', fn ($c) => $c->where('group', $type));
        }
        if (! empty($f['cat'])) {
            $q->whereHas('category', fn ($c) => $c->where('key', $f['cat']));
        }
        if (! empty($f['district'])) {
            $q->whereHas('district', fn ($d) => $d->where('name', $f['district']));
        }
        if (! empty($f['min'])) {
            $q->where('price', '>=', (int) $f['min']);
        }
        if (! empty($f['max'])) {
            $q->where('price', '<=', (int) $f['max']);
        }
        if (! empty($f['verified'])) {
            // verified ads (paid packages the admin marked) or ads from verified sellers
            $q->where(fn ($w) => $w
                ->where(fn ($a) => $a->whereNotNull('verified_at')->whereHas('plan', fn ($p) => $p->where('price', '>', 0)))
                ->orWhereHas('user', fn ($u) => $u->where('is_verified', true)));
        }
        if (! empty($f['featured'])) {
            $q->whereHas('plan', fn ($p) => $p->where('is_featured', true));
        }
        if (! empty($f['q'])) {
            $term = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($f['q'])) . '%';
            $q->where(fn ($w) => $w->where('title', 'like', $term)
                ->orWhere('town', 'like', $term)
                ->orWhere('description', 'like', $term)
                ->orWhereHas('district', fn ($d) => $d->where('name', 'like', $term))
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $term)));
        }

        return $q;
    }

    public function scopeSorted(Builder $q, ?string $sort): Builder
    {
        return match ($sort) {
            'new' => $q->orderByDesc('published_at'),
            'low' => $q->orderBy('price'),
            'high' => $q->orderByDesc('price'),
            // featured first: plan price is a good proxy for exposure level
            default => $q->orderByDesc(Plan::select('price')->whereColumn('plans.id', 'listings.plan_id'))
                ->orderByDesc('published_at'),
        };
    }

    /* ---------- state ---------- */
    /** Only paid packages can carry the admin's "Verified" mark. */
    public function canBeVerified(): bool
    {
        return $this->plan && ! $this->plan->isFree();
    }

    public function isVerifiedAd(): bool
    {
        return $this->verified_at !== null && $this->canBeVerified();
    }

    public function isLive(): bool
    {
        return $this->status === 'active' && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function needsPayment(): bool
    {
        // ads from a paid broker package need no payment of their own
        return ! $this->plan->isFree() && ! $this->broker_subscription_id && ! $this->payments()->where('status', 'paid')->exists();
    }

    /** Approve and put the ad live for the plan's number of days. */
    public function publish(): void
    {
        $this->forceFill([
            'status' => 'active',
            'rejection_reason' => null,
            'published_at' => now(),
            'first_published_at' => $this->first_published_at ?? now(), // agent commission month
            'expires_at' => now()->addDays($this->plan->days),
        ])->save();
        $this->lockAgentCommission();
    }

    /** The first time an agent's ad goes live, keep its package and commission for the agent's monthly pay. */
    public function lockAgentCommission(): void
    {
        if ($this->agent_id && $this->first_published_at && $this->agent_plan_id === null) {
            $this->forceFill(['agent_plan_id' => $this->plan_id, 'agent_commission' => $this->broker_subscription_id ? 0 : (int) $this->plan->agent_commission])->save();
        }
    }

    /**
     * Move a live (or just expired) ad to a bigger package after the upgrade is paid.
     * It keeps its ID; the end date becomes "today + the new package's days", and never gets shorter.
     */
    public function upgradeTo(Plan $plan): void
    {
        $newEnd = now()->addDays($plan->days);
        $this->forceFill([
            'plan_id' => $plan->id,
            'status' => in_array($this->status, ['active', 'expired'], true) ? 'active' : $this->status,
            'expires_at' => $this->expires_at && $this->expires_at->gt($newEnd) ? $this->expires_at : $newEnd,
        ])->save();
        $this->setRelation('plan', $plan);
    }

    public function packageTag(): string
    {
        return match (true) {
            $this->plan?->key === 'premium' => 'prem',
            (bool) $this->plan?->is_featured => 'feat',
            default => '',
        };
    }

    /* ---------- API shape (matches the frontend's card / detail format) ---------- */
    public function toCard(): array
    {
        $u = $this->user;
        $age = ($this->published_at ?? $this->created_at)?->diffInSeconds(now()) ?? 0;

        return [
            'id' => $this->ref,
            't' => $this->category->key,
            'g' => $this->deal === 'rent' ? 'rent' : $this->category->group,
            'title' => $this->title,
            'district' => $this->district->name,
            'town' => $this->town,
            'price' => (int) $this->price,
            'per' => $this->priceSuffix(),
            'reserved' => (bool) $this->reserved_at,
            'verified' => $this->isVerifiedAd(),
            'negotiable' => $this->negotiable,
            'cond' => $this->details['Condition'] ?? null,
            'specs' => $this->specs ?? [],
            'photos' => $this->photos->map(fn ($p) => $p->url())->values()->all(),
            'thumbs' => $this->photos->map(fn ($p) => $p->thumbUrl())->values()->all(),
            'grp' => $this->category->group,
            'pkg' => $this->packageTag(),
            'days' => round($age / 86400, 2),
            'phone' => $this->contact_phone,
            'wa' => $this->whatsapp,
            'seller' => [
                'name' => $this->contact_name ?: $u?->name,
                'type' => $this->sellerType(),
                'ini' => $u?->initials() ?? 'TR',
                'verified' => (bool) $u?->is_verified,
                'since' => $u?->created_at?->year,
                'ads' => $u ? ($u->live_ads ?? $u->listings()->live()->count()) : 0,
            ],
        ];
    }

    /**
     * "Broker" only on ads posted from a broker package; a broker's ads on a normal package show as "Owner".
     * Other seller types (e.g. "Agent", set by admin) are shown as they are.
     */
    public function sellerType(): string
    {
        $type = $this->user?->seller_type ?? 'owner';
        if ($this->broker_subscription_id) {
            $type = 'broker';
        } elseif ($type === 'broker') {
            $type = 'owner';
        }

        return ucfirst($type);
    }

    /** vehicle | land | property: decides which details and facilities apply. */
    public function kind(): string
    {
        return $this->category?->group === 'vehicle' ? 'vehicle' : ($this->category?->key === 'land' ? 'land' : 'property');
    }

    /** The short chips on ad cards, rebuilt from the details. */
    /** A floor area typed as a bare number gets its unit: "40000" -> "40,000 sqft". Text like "2,100 sqft" is kept. */
    public static function floorArea(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^\d[\d,]*(\.\d+)?$/', $value)) {
            $n = (float) str_replace(',', '', $value);

            return number_format($n, floor($n) == $n ? 0 : 1) . ' sqft';
        }

        return $value;
    }

    public static function specsFromDetails(string $kind, array $d): array
    {
        $pick = fn (string ...$keys) => collect($keys)->map(fn ($k) => $d[$k] ?? null)->first(fn ($v) => $v !== null && $v !== '');
        $chips = match ($kind) {
            'vehicle' => [$pick('Manufacture year', 'Year'), $pick('Mileage'),
                ($t = $pick('Transmission')) === 'Automatic' ? 'Auto' : $t],
            'land' => [$pick('Extent', 'Land size'), $pick('Land type')],
            default => [($b = $pick('No. of bedrooms', 'Bedrooms')) ? "{$b} Bed" : null,
                ($b = $pick('No. of bathrooms', 'Bathrooms')) ? "{$b} Bath" : null, $pick('Extent', 'Floor area', 'Size', 'Land size')],
        };

        return array_values(array_map('strval', array_filter($chips)));
    }

    /** "/month", "/day" or "/week" for rentals, "/perch" for land priced per perch, empty for a total price. */
    public function priceSuffix(): string
    {
        if ($this->deal === 'rent') {
            return '/' . ($this->rent_period ?: 'month');
        }

        return $this->price_unit === 'perch' ? '/perch' : '';
    }

    /** Can buyers bid on this ad right now? (Premium package, live, not reserved or sold.) */
    public function acceptsOffers(): bool
    {
        return (bool) $this->plan?->can_receive_offers && $this->isLive() && ! $this->reserved_at;
    }

    public function toDetail(): array
    {
        return $this->toCard() + [
            'desc' => $this->description,
            'details' => $this->details ?? [],
            'features' => $this->features ?? [],
            'can_offer' => (bool) $this->plan?->can_receive_offers,
            'can_share' => (bool) $this->plan?->can_share,
            'can_message' => (bool) $this->plan?->can_receive_messages,
            'views' => $this->views,
            'expires' => $this->expires_at?->toDateString(),
        ];
    }

    /** Eager loads needed by toCard(). */
    public static function cardRelations(): array
    {
        return ['category', 'district', 'plan', 'photos',
            'user' => fn ($q) => $q->withCount(['listings as live_ads' => fn ($l) => $l->live()])];
    }
}
