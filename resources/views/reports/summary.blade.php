<dl class="my-4 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="{{ $heading ?? 'Ringkasan hasil filter' }}">
    @foreach ($metrics as $label => $value)
        <div class="rounded-lg border border-slate-200 bg-white px-4 py-3">
            <dt class="text-sm text-slate-700">{{ $label }}</dt>
            <dd class="m-0 mt-1 text-2xl font-semibold tabular-nums text-indigo-800">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
