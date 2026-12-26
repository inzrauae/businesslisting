<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A package admin sells to brokers: a number of ads for a period, e.g. 30 ads for 1 month. */
class BrokerPackage extends Model
{
    protected $fillable = ['name', 'ads_limit', 'months', 'price', 'agent_commission', 'plan_id', 'description', 'is_active', 'sort'];

    protected $casts = ['is_active' => 'boolean', 'ads_limit' => 'integer', 'months' => 'integer', 'price' => 'integer', 'agent_commission' => 'integer'];

    /** The ad package each ad gets (listing days, photos, features). */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BrokerSubscription::class);
    }

    public function periodLabel(): string
    {
        return $this->months === 1 ? '1 month' : "{$this->months} months";
    }

    /** "Rs. 167 per ad" */
    public function perAdLabel(): string
    {
        return 'Rs. ' . number_format((int) round($this->price / max(1, $this->ads_limit))) . ' per ad';
    }
}
