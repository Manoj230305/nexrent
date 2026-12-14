<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'mobile',
        'role',
        'is_active',
        'owner_id',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Returns the owning account ID (supports future multi-staff accounts per owner).
     */
    public function ownerAccountId(): int
    {
        return (int) ($this->owner_id ?? $this->id);
    }

    public function ownerProfile(): HasOne
    {
        return $this->hasOne(OwnerProfile::class, 'user_id', 'id');
    }

    /**
     * Resolves the effective OwnerProfile for an owner or future staff member.
     */
    public function resolvedOwnerProfile(): ?OwnerProfile
    {
        if ($this->owner_id) {
            return $this->parentOwner?->ownerProfile;
        }

        return $this->ownerProfile;
    }

    public function parentOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function staffMembers(): HasMany
    {
        return $this->hasMany(User::class, 'owner_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class, 'user_id');
    }

    public function ownerBookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class, 'owner_id');
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'owner_id');
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class, 'owner_id');
    }

    public function rentRecords(): HasMany
    {
        return $this->hasMany(RentRecord::class, 'owner_id');
    }

    public function rentPayments(): HasMany
    {
        return $this->hasMany(RentPayment::class, 'owner_id');
    }

    public function isApprovedActiveOwner(): bool
    {
        if (! $this->isOwner() || ! $this->is_active) {
            return false;
        }

        $profile = $this->resolvedOwnerProfile();

        return $profile !== null
            && $profile->isApproved()
            && $profile->isActive();
    }
}
