<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'phone', 'email', 'password', 'role', 'is_super_admin', 'seller_type',
        'is_verified', 'status', 'phone_verified_at', 'last_login_at', 'agent_code', 'agent_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_verified' => 'boolean',
            'is_super_admin' => 'boolean',
            'agent_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** Ads this user brought in as a Trilink agent (they may belong to customers). */
    public function agentListings(): HasMany
    {
        return $this->hasMany(Listing::class, 'agent_id');
    }

    public function brokerSubscriptions(): HasMany
    {
        return $this->hasMany(BrokerSubscription::class);
    }

    /** The running broker package with ads left (the one that ends first), or null. */
    public function usableBrokerSubscription(): ?BrokerSubscription
    {
        return $this->brokerSubscriptions()->where('status', 'active')->where('ends_at', '>', now())
            ->orderBy('ends_at')->get()->first(fn ($s) => $s->remaining() > 0);
    }

    /** An active Trilink field agent: has an agent ID and can use the agent dashboard. */
    public function isAgent(): bool
    {
        return $this->agent_code !== null && $this->agent_active && ! $this->isAdmin();
    }

    /** Next free agent ID: AG001, AG002, ... */
    public static function nextAgentCode(): string
    {
        $max = static::whereNotNull('agent_code')->pluck('agent_code')
            ->map(fn ($c) => (int) preg_replace('/\D/', '', $c))->max() ?? 0;

        return 'AG' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    /** "ag 7", "AG007", "7" -> "AG007" ("" when empty). */
    public static function normalizeAgentCode(?string $code): string
    {
        $code = strtoupper(preg_replace('/\s+/', '', (string) $code));
        if (preg_match('/^(?:AG)?0*(\d{1,6})$/', $code, $m)) {
            return 'AG' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /** The active agent with this ID, or null. */
    public static function findAgent(?string $code): ?self
    {
        $code = static::normalizeAgentCode($code);

        return $code === '' ? null
            : static::where('agent_code', $code)->where('agent_active', true)->where('status', 'active')->first();
    }

    public function savedListings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'saved_listings')
            ->withPivot('price_when_saved')->withTimestamps();
    }

    /** The super admin can also delete registered users. */
    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && $this->is_super_admin;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }

    /** Two-letter initials for the avatar circle. */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [''];
        $ini = mb_substr($words[0], 0, 1) . (isset($words[1]) ? mb_substr($words[1], 0, 1) : mb_substr($words[0], 1, 1));

        return mb_strtoupper($ini ?: 'TR');
    }
}
