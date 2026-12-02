<?php

namespace App\Policies;

use App\Enums\DesignApprovalStatus;
use App\Enums\Role;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Models\User;

class DesignRevisionPolicy
{
    public function __construct(private OrderPolicy $orders) {}

    public function viewHistory(User $actor, Order $order): bool
    {
        return in_array($actor->assignedRole(), [Role::Owner, Role::Admin, Role::Designer], true)
            && $this->orders->view($actor, $order);
    }

    public function upload(User $actor, Order $order): bool
    {
        return $actor->assignedRole() === Role::Designer && $this->orders->view($actor, $order);
    }

    public function review(User $actor, DesignRevision $revision): bool
    {
        return $this->orders->manage($actor) && $this->orders->view($actor, $revision->order);
    }

    public function download(User $actor, DesignRevision $revision): bool
    {
        if ($actor->assignedRole() !== Role::Production) {
            return $this->viewHistory($actor, $revision->order);
        }

        return $revision->approval_status === DesignApprovalStatus::Approved
            && $this->orders->view($actor, $revision->order)
            && $revision->order->approvedDesign()->first()?->is($revision) === true;
    }
}
