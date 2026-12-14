<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentRecord extends Model
{
    protected $fillable = [
        'owner_id',
        'tenant_id',
        'tenancy_id',
        'property_id',
        'billing_cycle',
        'due_date',
        'amount_due',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'amount_due' => 'float',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(RentPayment::class)->orderByDesc('payment_date')->orderByDesc('id');
    }

    public function scopeForOwner(Builder $query, int $ownerId): Builder
    {
        return $query->where('owner_id', $ownerId);
    }

    public function getAmountPaidAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            return round((float) $this->payments->sum('amount'), 2);
        }

        return round((float) $this->payments()->sum('amount'), 2);
    }

    public function getBalanceAttribute(): float
    {
        return max(0.0, round((float) $this->amount_due - $this->amount_paid, 2));
    }

    /**
     * Recompute and persist status based on payments received and due date.
     */
    public function recalculateStatus(): void
    {
        $paid = round((float) $this->payments()->sum('amount'), 2);
        $due = round((float) $this->amount_due, 2);

        if ($paid >= $due && $due > 0) {
            $newStatus = 'Paid';
        } elseif ($this->due_date && $this->due_date->lt(now()->startOfDay())) {
            $newStatus = 'Overdue';
        } elseif ($paid > 0) {
            $newStatus = 'Partial';
        } else {
            $newStatus = 'Pending';
        }

        if ($this->status !== $newStatus) {
            $this->status = $newStatus;
            $this->save();
        }
    }
}
