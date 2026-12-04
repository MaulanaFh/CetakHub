@php($latestVisible = $revisions->first())

<section class="account-card mt-6" aria-labelledby="design-title">
    <h2 id="design-title">Desain dan revisi</h2>

    @if ($role === \App\Enums\Role::Inventory)
        <p>Status desain: {{ $inventoryStatus?->label() ?? 'Belum ada desain' }}.</p>
    @elseif ($latestVisible)
        <h3>{{ $canViewHistory ? 'Riwayat versi' : 'File yang disetujui' }}</h3>
        <ol class="timeline">
            @foreach ($revisions as $revision)
                <li @if ($loop->first) aria-current="true" @endif>
                    <h4>Versi {{ $revision->version }} · {{ $revision->original_filename }}</h4>
                    <div class="form-actions">
                        <x-badge :status="$revision->approval_status" />
                        @if ($loop->first && $canViewHistory)
                            <x-badge :label="'Versi terbaru: '.$revision->version" tone="indigo" />
                        @endif
                        @if ($loop->first && $revision->approval_status === \App\Enums\DesignApprovalStatus::Approved)
                            <x-badge label="Desain final" tone="green" />
                        @endif
                    </div>
                    <dl class="account-details">
                        <dt>Pengunggah</dt><dd>{{ $revision->uploader->name }} · <time datetime="{{ $revision->created_at->toIso8601String() }}">{{ $revision->created_at->format('d/m/Y H:i') }}</time></dd>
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
                    <a class="button button-secondary" href="{{ route('orders.designs.download', [$order, $revision]) }}"><x-icon name="download" /> Unduh versi {{ $revision->version }}</a>
                </li>
            @endforeach
        </ol>
    @else
        <x-empty-state>{{ $canViewHistory ? 'Belum ada desain yang diunggah.' : 'Belum ada desain final yang disetujui.' }}</x-empty-state>
    @endif

    <x-field-error name="design_file" id="error-design-file" />
    <x-field-error name="design_review" />

    @if (! $order->trashed() && $order->status === \App\Enums\OrderStatus::InDesign)
        @can('upload', [\App\Models\DesignRevision::class, $order])
            <form class="account-fields mt-6" method="POST" action="{{ route('orders.designs.store', $order) }}" enctype="multipart/form-data">
                @csrf
                <div>
                    <label for="design_file">File desain</label>
                    <input id="design_file" name="design_file" type="file" accept=".pdf,.png,.jpg,.jpeg" required
                        aria-describedby="design-formats{{ $errors->has('design_file') ? ' error-design-file' : '' }}"
                        @error('design_file') aria-invalid="true" @enderror>
                    <p id="design-formats" class="form-hint">PDF, PNG, JPG, atau JPEG. Maksimal 20 MiB.</p>
                </div>
                <div>
                    <label for="design_notes">Catatan desainer (opsional)</label>
                    <textarea id="design_notes" name="notes" @error('notes') aria-invalid="true" aria-describedby="error-design_notes" @enderror maxlength="5000" rows="3">{{ is_scalar(old('notes')) ? old('notes') : '' }}</textarea>
                    <x-field-error name="notes" id="error-design_notes" />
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
                    <textarea id="review_notes" name="review_notes" @error('review_notes') aria-invalid="true" aria-describedby="error-review_notes" @enderror maxlength="5000" rows="3">{{ is_scalar(old('review_notes')) ? old('review_notes') : '' }}</textarea>
                    <x-field-error name="review_notes" id="error-review_notes" />
                </div>
                <div class="form-actions">
                    <button class="button button-secondary" type="submit">Minta revisi</button>
                    <button class="button" type="submit" formaction="{{ route('orders.designs.approve', [$order, $latestVisible]) }}"
                        data-confirm="Catat persetujuan pelanggan untuk versi desain ini?">Setujui desain</button>
                </div>
            </form>
        @endcan
    @endif
</section>
