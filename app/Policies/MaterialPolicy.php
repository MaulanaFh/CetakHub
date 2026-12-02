<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Material;
use App\Models\User;

class MaterialPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->is_active
            && in_array($actor->assignedRole(), [Role::Owner, Role::Admin, Role::Inventory, Role::Production], true);
    }

    public function viewArchived(User $actor): bool
    {
        return $this->viewAny($actor) && $actor->assignedRole() !== Role::Production;
    }

    public function view(User $actor, Material $material): bool
    {
        return $material->trashed() ? $this->viewArchived($actor) : $this->viewAny($actor);
    }

    public function manage(User $actor): bool
    {
        return $actor->is_active && $actor->assignedRole() === Role::Inventory;
    }
}
