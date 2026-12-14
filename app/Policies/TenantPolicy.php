<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $tenant->owner_id === $user->ownerAccountId();
    }

    public function create(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $tenant->owner_id === $user->ownerAccountId();
    }

    public function endTenancy(User $user, Tenant $tenant): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $tenant->owner_id === $user->ownerAccountId();
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $tenant->owner_id === $user->ownerAccountId();
    }
}
