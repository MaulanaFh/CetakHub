@php($latestVisible = $revisions->first())

<section class="account-card mt-6" aria-labelledby="design-title">
    <h2 id="design-title">Desain dan revisi</h2>

    @if ($role === \App\Enums\Role::Inventory)
        <p>Status desain: {{ $inventoryStatus?->label() ?? 'Belum ada desain' }}.</p>
    @elseif ($latestVisible)
        <p>{{ $canViewHistory ? 'Versi terbaru' : 'Desain final' }}: {{ $latestVisible->version }} · {{ $latestVisible->approval_status->label() }}</p>
        <h3>{{ $canViewHistory ? 'Riwayat versi' : 'File yang disetujui' }}</h3>
        <ol class="space-y-4 ps-5">
            @foreach ($revisions as $revision)
                <li>
                    <h4 class="break-all">Versi {{ $revision->version }} · {{ $revision->original_filename }}</h4>
                    <dl class="account-details">
                        <dt>Status</dt><dd>{{ $revision->approval_status->label() }}</dd>
                        <dt>Pengunggah</dt><dd>{{ $revision->uploader->name }} · {{ $revision->created_at->format('d/m/Y H:i') }}</dd>
                        @if ($revision->notes)
                            <dt>Catatan desain</dt><dd class="whitespace-pre-line">{{ $revision->notes }}</dd>
                        @endif
                        @if ($revision->reviewed_at)
                            <dt>Peninjau</dt><dd>{{ $revision->reviewer?->name ?? '—' }} · {{ $revision->reviewed_at->format('d/m/Y H:i') }}</dd>
                            @if ($revision->review_notes)
                                <dt>Catatan keputusan</dt><dd class="whitespace-pre-line">{{ $revision->review_notes }}</dd>
                            @endif
                        @endif
                    </dl>
                    @can('download', $revision)
                        <a href="{{ route('orders.designs.download', [$order, $revision]) }}">Unduh versi {{ $revision->version }}</a>
                    @endcan
                </li>
            @endforeach
        </ol>
    @else
        <p>{{ $canViewHistory ? 'Belum ada desain yang diunggah.' : 'Belum ada desain final yang disetujui.' }}</p>
    @endif

    <x-field-error name="design_file" />
    <x-field-error name="design_review" />

    @if (! $order->trashed() && $order->status === \App\Enums\OrderStatus::InDesign)
        @can('upload', [\App\Models\DesignRevision::class, $order])
            <form class="account-fields mt-6" method="POST" action="{{ route('orders.designs.store', $order) }}" enctype="multipart/form-data">
                @csrf
                <div>
                    <label for="design_file">File desain</label>
                    <input id="design_file" name="design_file" type="file" accept=".pdf,.png,.jpg,.jpeg" required aria-describedby="design-formats">
                    <p id="design-formats" class="text-sm">PDF, PNG, JPG, atau JPEG. Maksimal 20 MiB.</p>
                </div>
                <div>
                    <label for="design_notes">Catatan desainer (opsional)</label>
                    <textarea id="design_notes" name="notes" class="w-full rounded-md border border-slate-400 p-2" maxlength="5000" rows="3">{{ is_scalar(old('notes')) ? old('notes') : '' }}</textarea>
                    <x-field-error name="notes" />
                </div>
                <div><button class="button" type="submit">Unggah desain</button></div>
            </form>
        @endcan
    @endif

    @if (! $order->trashed() && $order->status === \App\Enums\OrderStatus::WaitingApproval && $latestVisible?->approval_status === \App\Enums\DesignApprovalStatus::Pending)
        @can('review', $latestVisible)
            <form class="account-fields mt-6" method="POST" action="{{ route('orders.designs.request-revision', [$order, $latestVisible]) }}">
                @csrf
                @method('PATCH')
                <div>
                    <label for="review_notes">Catatan keputusan (wajib untuk permintaan revisi)</label>
                    <textarea id="review_notes" name="review_notes" class="w-full rounded-md border border-slate-400 p-2" maxlength="5000" rows="3">{{ is_scalar(old('review_notes')) ? old('review_notes') : '' }}</textarea>
                    <x-field-error name="review_notes" />
                </div>
                <div class="form-actions">
                    <button class="button button-secondary" type="submit">Minta revisi</button>
                    <button class="button" type="submit" formaction="{{ route('orders.designs.approve', [$order, $latestVisible]) }}"
                        onclick="return confirm('Catat persetujuan pelanggan untuk versi desain ini?')">Setujui desain</button>
                </div>
            </form>
        @endcan
    @endif
</section>
