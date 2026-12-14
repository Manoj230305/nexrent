<?php

namespace App\Policies;

use App\Models\RentRecord;
use App\Models\User;

class RentRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function view(User $user, RentRecord $rentRecord): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $rentRecord->owner_id === $user->ownerAccountId();
    }

    public function create(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function recordPayment(User $user, RentRecord $rentRecord): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $rentRecord->owner_id === $user->ownerAccountId();
    }
}
