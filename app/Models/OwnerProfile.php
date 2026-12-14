<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerProfile extends Model
{
    protected $fillable = [
        'user_id',
        'business_name',
        'owner_name',
        'contact_number',
        'public_email',
        'address',
        'city',
        'account_status',
        'approval_status',
        'rejection_reason',
        'approved_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->approval_status === 'rejected';
    }

    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->account_status === 'suspended';
    }

    public function getFormattedPhoneAttribute(): string
    {
        $raw = trim((string) $this->contact_number);
        if ($raw === '' || str_starts_with($raw, '+')) {
            return $raw;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return '+91 ' . substr($digits, 2);
        }
        if (strlen($digits) === 10) {
            return '+91 ' . $digits;
        }

        return '+91 ' . $raw;
    }
}
