<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class StockMovementPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canSignIn() && $actor->assignedRole() !== Role::Designer;
    }

    public function manage(User $actor): bool
    {
        return $actor->canSignIn() && $actor->assignedRole() === Role::Inventory;
    }
}
