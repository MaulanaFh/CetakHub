<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->is_active && in_array($actor->assignedRole(), [Role::Owner, Role::Admin], true);
    }

    public function manage(User $actor): bool
    {
        return $actor->is_active && $actor->assignedRole() === Role::Admin;
    }

    public function view(User $actor, Customer $customer): bool
    {
        return $this->viewAny($actor);
    }
}
