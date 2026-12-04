@if ($order->status === \App\Enums\OrderStatus::Cancelled)
    <x-alert tone="error" class="mt-4">Pesanan ini telah dibatalkan.</x-alert>
@else
    @php
        $stages = [
            \App\Enums\OrderStatus::Pending,
            \App\Enums\OrderStatus::InDesign,
            \App\Enums\OrderStatus::WaitingApproval,
            \App\Enums\OrderStatus::WaitingMaterial,
            \App\Enums\OrderStatus::ReadyProduction,
            \App\Enums\OrderStatus::InProduction,
            \App\Enums\OrderStatus::Completed,
        ];
    @endphp
    <ol class="workflow" aria-label="Alur pesanan">
        @foreach ($stages as $stage)
            <li @if ($order->status === $stage) aria-current="step" @endif>
                {{ $stage->label() }}
                @if ($order->status === $stage)<span class="workflow-current">Saat ini</span>@endif
            </li>
        @endforeach
    </ol>
    @if ($order->status === \App\Enums\OrderStatus::InDesign && $canViewHistory
        && $revisions->first()?->approval_status === \App\Enums\DesignApprovalStatus::RevisionNeeded)
        <x-alert tone="warning">Revisi desain sedang dikerjakan.</x-alert>
    @endif
@endif
