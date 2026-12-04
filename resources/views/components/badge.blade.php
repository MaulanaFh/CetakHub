@props(['status' => null, 'label' => null, 'tone' => null])

@php
    $tone ??= match ($status) {
        \App\Enums\OrderStatus::InDesign => 'violet',
        \App\Enums\OrderStatus::WaitingApproval, \App\Enums\DesignApprovalStatus::Pending,
        \App\Enums\Role::Owner => 'indigo',
        \App\Enums\OrderStatus::WaitingMaterial, \App\Enums\DesignApprovalStatus::RevisionNeeded,
        \App\Enums\StockCondition::Low, \App\Enums\ProductionStatus::Finishing => 'amber',
        \App\Enums\OrderStatus::ReadyProduction, \App\Enums\ProductionStatus::WaitingQueue,
        \App\Enums\Role::Production => 'cyan',
        \App\Enums\OrderStatus::InProduction, \App\Enums\ProductionStatus::Printing,
        \App\Enums\Role::Admin => 'blue',
        \App\Enums\OrderStatus::Completed, \App\Enums\DesignApprovalStatus::Approved,
        \App\Enums\ProductionStatus::Completed, \App\Enums\StockCondition::Safe, \App\Enums\StockMovementType::In => 'green',
        \App\Enums\OrderStatus::Cancelled, \App\Enums\StockCondition::Empty => 'red',
        \App\Enums\Role::Designer => 'violet',
        \App\Enums\Role::Inventory, \App\Enums\StockMovementType::Out => 'amber',
        default => 'slate',
    };
@endphp

<span {{ $attributes->class('badge') }} data-tone="{{ $tone }}" @if ($status) data-status="{{ $status->value }}" @endif>
    {{ $label ?? $status?->label() }}
</span>
