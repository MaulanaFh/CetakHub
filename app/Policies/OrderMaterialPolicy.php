<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\User;

class OrderMaterialPolicy
{
    public function view(User $actor, Order $order): bool
    {
        if (! $actor->canSignIn()) {
            return false;
        }

        return match ($actor->assignedRole()) {
            Role::Owner, Role::Admin, Role::Inventory => app(OrderPolicy::class)->view($actor, $order),
            Role::Production => in_array($order->status, [OrderStatus::ReadyProduction, OrderStatus::InProduction, OrderStatus::Completed], true)
                && $order->stockMovements()->exists() && app(OrderPolicy::class)->view($actor, $order),
            default => false,
        };
    }

    public function manage(User $actor, Order $order): bool
    {
        return $actor->assignedRole() === Role::Inventory && $this->view($actor, $order);
    }
}
