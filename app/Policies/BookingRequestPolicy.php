<?php

namespace App\Policies;

use App\Models\BookingRequest;
use App\Models\User;

class BookingRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function view(User $user, BookingRequest $bookingRequest): bool
    {
        if ($user->isCustomer()) {
            return (int) $bookingRequest->user_id === (int) $user->id;
        }

        return $user->isApprovedActiveOwner()
            && (int) $bookingRequest->owner_id === $user->ownerAccountId();
    }

    public function approve(User $user, BookingRequest $bookingRequest): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $bookingRequest->owner_id === $user->ownerAccountId();
    }

    public function reject(User $user, BookingRequest $bookingRequest): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $bookingRequest->owner_id === $user->ownerAccountId();
    }
}
