<?php

namespace App\Policies;

use App\Models\Tenancy;
use App\Models\User;

class TenancyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function view(User $user, Tenancy $tenancy): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $tenancy->owner_id === $user->ownerAccountId();
    }

    public function create(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function update(User $user, Tenancy $tenancy): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $tenancy->owner_id === $user->ownerAccountId();
    }
}
