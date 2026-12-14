<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenancy extends Model
{
    protected $fillable = [
        'owner_id',
        'property_id',
        'tenant_id',
        'booking_request_id',
        'monthly_rent',
        'security_deposit',
        'start_date',
        'duration',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'float',
            'security_deposit' => 'float',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function bookingRequest(): BelongsTo
    {
        return $this->belongsTo(BookingRequest::class);
    }

    public function rentRecords(): HasMany
    {
        return $this->hasMany(RentRecord::class, 'tenancy_id')->orderByDesc('billing_cycle');
    }

    public function scopeForOwner(Builder $query, int $ownerId): Builder
    {
        return $query->where('owner_id', $ownerId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'Active');
    }
}
