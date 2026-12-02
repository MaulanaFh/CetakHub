<span class="inline-block rounded bg-slate-200 px-2 py-1 text-sm font-semibold text-slate-800">{{ $order->status->label() }}</span>
@if ($order->trashed())
    <span class="inline-block rounded bg-slate-100 px-2 py-1 text-sm text-slate-700">Diarsipkan</span>
@endif
