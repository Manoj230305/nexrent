<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Property extends Model
{
    protected $fillable = [
        'owner_id',
        'name',
        'type',
        'location',
        'address',
        'bedrooms',
        'bathrooms',
        'area_sqft',
        'furnishing',
        'monthly_rent',
        'security_deposit',
        'status',
        'is_featured',
        'listing_status',
        'is_active',
        'listing_rejection_reason',
        'listing_reviewed_at',
        'listing_reviewed_by',
        'description',
        'amenities',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'area_sqft' => 'integer',
            'monthly_rent' => 'float',
            'security_deposit' => 'float',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'amenities' => 'array',
            'listing_reviewed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function listingReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'listing_reviewed_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class);
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function activeTenant(): HasOne
    {
        return $this->hasOne(Tenant::class)->where('status', 'Active');
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class)->orderByDesc('id');
    }

    public function activeTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class)->where('status', 'Active');
    }

    public function rentRecords(): HasMany
    {
        return $this->hasMany(RentRecord::class);
    }

    public function scopeForOwner(Builder $query, int $ownerId): Builder
    {
        return $query->where('owner_id', $ownerId);
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function scopePubliclyVisible(Builder $query, bool $requireAvailable = true): Builder
    {
        $query->whereNull('archived_at')
            ->where('is_active', true)
            ->whereHas('owner', function (Builder $ownerQuery) {
                $ownerQuery->where('role', 'owner')
                    ->where('is_active', true)
                    ->whereHas('ownerProfile', function (Builder $profileQuery) {
                        $profileQuery->where('approval_status', 'approved')
                            ->where('account_status', 'active');
                    });
            });

        if ($requireAvailable) {
            $query->where('status', 'Available');
        }

        if (PlatformSetting::requireListingApproval()) {
            $query->where('listing_status', 'approved');
        } else {
            $query->where('listing_status', '!=', 'rejected');
        }

        return $query;
    }

    public function isAvailable(): bool
    {
        return $this->status === 'Available';
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isPubliclyVisible(bool $requireAvailable = true): bool
    {
        if ($this->isArchived() || ! $this->is_active) {
            return false;
        }

        if ($requireAvailable && ! $this->isAvailable()) {
            return false;
        }

        if (PlatformSetting::requireListingApproval()) {
            if ($this->listing_status !== 'approved') {
                return false;
            }
        } elseif ($this->listing_status === 'rejected') {
            return false;
        }

        $owner = $this->relationLoaded('owner') ? $this->owner : $this->owner()->with('ownerProfile')->first();

        return $owner !== null && $owner->isApprovedActiveOwner();
    }

    /**
     * Public-safe owner details intended for prospective renters on the User Portal.
     *
     * @return array{name: string, business_name: string, phone: string, email: ?string, city: ?string}
     */
    public function getPublicOwnerContactAttribute(): array
    {
        $owner = $this->relationLoaded('owner') ? $this->owner : $this->owner()->with('ownerProfile')->first();
        $profile = $owner?->ownerProfile;

        return [
            'name' => $profile?->owner_name ?: ($owner?->name ?? 'Verified Owner'),
            'business_name' => $profile?->business_name ?: ($owner?->name ?? 'NexRent Partner'),
            'phone' => $profile?->formatted_phone ?: '',
            'email' => $profile?->public_email,
            'city' => $profile?->city,
        ];
    }

    public function getPrimaryImageUrlAttribute(): string
    {
        $img = $this->relationLoaded('primaryImage')
            ? $this->primaryImage
            : ($this->relationLoaded('images') ? $this->images->first() : $this->primaryImage()->first());

        if ($img) {
            return $img->url;
        }

        return asset('user/assets/images/prop-apartment-1.jpg');
    }

    public function getSlugAttribute(): string
    {
        $slug = Str::slug(trim($this->name . ' ' . $this->location));

        return $slug !== '' ? $slug : 'property-' . $this->id;
    }

    public function getPublicUrlAttribute(): string
    {
        return route('properties.show', [
            'property' => $this->id,
            'slug' => $this->slug,
        ]);
    }
}
