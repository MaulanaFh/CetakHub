<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canSignIn();
    }

    public function view(User $actor, Order $order): bool
    {
        return $this->viewAny($actor)
            && Order::withTrashed()->visibleTo($actor)->whereKey($order->getKey())->exists();
    }

    public function manage(User $actor): bool
    {
        return $actor->canSignIn() && $actor->assignedRole() === Role::Admin;
    }

    public function startDesign(User $actor, Order $order): bool
    {
        return $actor->assignedRole() === Role::Designer && $this->view($actor, $order);
    }
}
