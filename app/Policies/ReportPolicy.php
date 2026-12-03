<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class ReportPolicy
{
    public function orders(User $actor): bool
    {
        return $actor->canSignIn() && in_array($actor->assignedRole(), [Role::Owner, Role::Admin], true);
    }

    public function stock(User $actor): bool
    {
        return $this->orders($actor) || ($actor->canSignIn() && $actor->assignedRole() === Role::Inventory);
    }

    public function production(User $actor): bool
    {
        return $this->orders($actor) || ($actor->canSignIn() && $actor->assignedRole() === Role::Production);
    }
}
