<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Order;
use App\Models\User;

class ProductionHistoryPolicy
{
    public function __construct(private OrderPolicy $orders) {}

    public function viewAny(User $actor): bool
    {
        return $actor->canSignIn()
            && in_array($actor->assignedRole(), [Role::Owner, Role::Admin, Role::Production], true);
    }

    public function view(User $actor, Order $order): bool
    {
        return $this->viewAny($actor) && $this->orders->view($actor, $order);
    }

    public function advance(User $actor, Order $order): bool
    {
        return $actor->assignedRole() === Role::Production && $this->orders->view($actor, $order);
    }
}
