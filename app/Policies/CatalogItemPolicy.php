<?php

namespace App\Policies;

use App\Models\CatalogItem;
use App\Models\User;

class CatalogItemPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, CatalogItem $item): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, CatalogItem $item): bool
    {
        return (bool) $user->is_admin;
    }

    public function restore(User $user, CatalogItem $item): bool
    {
        return (bool) $user->is_admin;
    }

    public function forceDelete(User $user, CatalogItem $item): bool
    {
        return false;
    }
}
