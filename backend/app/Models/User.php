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
        'is_verified', 'status', 'phone_verified_at', 'last_login_at',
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
            'password' => 'hashed',
        ];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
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
