<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->is_active && ($actor->assignedRole()?->manageableRoles() ?? []) !== [];
    }

    public function view(User $actor, User $target): bool
    {
        return $this->viewAny($actor)
            && ($actor->assignedRole() === Role::Owner || in_array($target->assignedRole(), $actor->assignedRole()->manageableRoles(), true));
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->view($actor, $target);
    }

    public function assignRole(User $actor, Role $role): bool
    {
        return $this->viewAny($actor) && in_array($role, $actor->assignedRole()->manageableRoles(), true);
    }
}
