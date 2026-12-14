<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function view(User $user, Property $property): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $property->owner_id === $user->ownerAccountId();
    }

    public function create(User $user): bool
    {
        return $user->isApprovedActiveOwner();
    }

    public function update(User $user, Property $property): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $property->owner_id === $user->ownerAccountId();
    }

    public function delete(User $user, Property $property): bool
    {
        return $user->isApprovedActiveOwner()
            && (int) $property->owner_id === $user->ownerAccountId();
    }
}
