<x-badge :status="$order->status" />
@if ($order->trashed())
    <x-badge label="Diarsipkan" />
@endif
