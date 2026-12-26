<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A Trilink field agent: a separate account from website users (an agent can also have a normal user
 * account for their own ads). Registers with a form, is approved by admin and gets an agent ID (TLA001),
 * logs in with that ID and a password, and must add NIC photos and bank details (with a passbook photo)
 * for salary payments before posting ads.
 */
class Agent extends Authenticatable
{
    protected $fillable = [
        'code', 'name', 'email', 'phone', 'nic', 'nic_front', 'nic_back', 'dob', 'address', 'district',
        'bank_name', 'bank_branch', 'account_name', 'account_number', 'passbook', 'password', 'status', 'approved_at', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['dob' => 'date', 'approved_at' => 'datetime', 'last_login_at' => 'datetime', 'password' => 'hashed'];
    }

    /** Ads credited to this agent (posted by the agent, or by customers who typed the agent ID). */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** Broker packages sold with this agent's ID. */
    public function brokerSubscriptions(): HasMany
    {
        return $this->hasMany(BrokerSubscription::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->code !== null;
    }

    /** Photos the agent uploads after logging in (kept on the private disk). */
    public const DOCUMENTS = ['nic_front' => 'NIC front', 'nic_back' => 'NIC back', 'passbook' => 'Bank passbook (front page)'];

    /** NIC photos and bank details are needed before the agent can post ads (they are used to pay the agent). */
    public function needsPayDetails(): bool
    {
        foreach (['nic', 'nic_front', 'nic_back', 'bank_name', 'bank_branch', 'account_name', 'account_number', 'passbook'] as $f) {
            if (blank($this->{$f})) {
                return true;
            }
        }

        return false;
    }

    public function statusLabel(): string
    {
        return ['pending' => 'Waiting for approval', 'active' => 'Active', 'stopped' => 'Stopped', 'rejected' => 'Not approved'][$this->status] ?? $this->status;
    }

    public const PREFIX = 'TLA';

    /** Next free agent ID: TLA001, TLA002, ... */
    public static function nextCode(): string
    {
        $max = static::whereNotNull('code')->pluck('code')->map(fn ($c) => (int) preg_replace('/\D/', '', $c))->max() ?? 0;

        return self::PREFIX . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    /** "tla 7", "TLA007", "7" (and the old "AG007") -> "TLA007" ("" when empty). */
    public static function normalizeCode(?string $code): string
    {
        $code = strtoupper(preg_replace('/\s+/', '', (string) $code));
        if (preg_match('/^(?:TLA|AG)?0*(\d{1,6})$/', $code, $m)) {
            return self::PREFIX . str_pad($m[1], 3, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /** The active agent with this ID, or null. */
    public static function findActive(?string $code): ?self
    {
        $code = static::normalizeCode($code);

        return $code === '' ? null : static::where('code', $code)->where('status', 'active')->first();
    }
}
