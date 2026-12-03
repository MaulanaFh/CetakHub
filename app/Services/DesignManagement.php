<?php

namespace App\Services;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use RuntimeException;
use Throwable;

class DesignManagement
{
    public function __construct(private OrderManagement $orders) {}

    public function upload(Order $order, User $actor, UploadedFile $file, ?string $notes): void
    {
        $disk = Storage::disk(DesignRevision::DISK);
        $path = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $attemptedWrite = false;

        try {
            // A filesystem write must not be retried automatically with the database transaction.
            $this->orders->withLockedOrder($order, function (Order $locked) use ($actor, $file, $notes, $disk, $path, &$attemptedWrite): void {
                Gate::forUser(User::query()->lockForUpdate()->findOrFail($actor->getKey()))
                    ->authorize('upload', [DesignRevision::class, $locked]);
                $this->orders->ensureTransition($locked, OrderStatus::WaitingApproval);
                $latest = $this->lockLatestRevision($locked);

                if ($latest !== null && $latest->approval_status !== DesignApprovalStatus::RevisionNeeded) {
                    throw ValidationException::withMessages(['design_file' => 'Versi baru hanya dapat diunggah setelah revisi diminta.']);
                }

                if ($disk->exists($path)) {
                    throw ValidationException::withMessages(['design_file' => 'Lokasi penyimpanan bertabrakan. Coba unggah kembali.']);
                }

                $revision = new DesignRevision;
                $revision->forceFill([
                    'version' => ($latest?->version ?? 0) + 1,
                    'file_path' => $path,
                    'original_filename' => $this->originalFilename($file),
                    'notes' => $notes,
                ]);
                $revision->uploader()->associate($actor);
                // Reserve the unique path before touching the filesystem.
                if (! $locked->designRevisions()->save($revision)) {
                    throw new RuntimeException('Revisi desain gagal disimpan.');
                }

                $attemptedWrite = true;
                if ($disk->putFileAs('', $file, $path, 'private') === false) {
                    throw ValidationException::withMessages(['design_file' => 'File desain gagal disimpan.']);
                }

                if (! $locked->forceFill(['status' => OrderStatus::WaitingApproval])->save()) {
                    throw new RuntimeException('Perubahan status pesanan gagal disimpan.');
                }
            }, attempts: 1);
        } catch (Throwable $error) {
            if ($attemptedWrite) {
                try {
                    $disk->delete($path);
                } catch (FilesystemException $cleanupError) {
                    report($cleanupError);
                }
            }

            if ($error instanceof FilesystemException) {
                report($error);

                throw ValidationException::withMessages(['design_file' => 'File desain gagal disimpan.']);
            }

            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['design_file' => 'Lokasi penyimpanan atau versi bertabrakan. Coba unggah kembali.']);
            }

            throw $error;
        }
    }

    public function review(Order $order, DesignRevision $revision, User $actor, DesignApprovalStatus $decision, ?string $notes): void
    {
        $target = match ($decision) {
            DesignApprovalStatus::Approved => OrderStatus::WaitingMaterial,
            DesignApprovalStatus::RevisionNeeded => OrderStatus::InDesign,
            DesignApprovalStatus::Pending => throw new \InvalidArgumentException('Invalid review decision.'),
        };

        $this->orders->withLockedOrder($order, function (Order $locked) use ($revision, $actor, $decision, $notes, $target): void {
            abort_unless((int) $revision->order_id === $locked->getKey(), 404);
            $revision->setRelation('order', $locked);
            Gate::forUser(User::query()->lockForUpdate()->findOrFail($actor->getKey()))->authorize('review', $revision);

            $latest = $this->lockLatestRevision($locked);
            if ($latest === null || ! $latest->is($revision) || $latest->approval_status !== DesignApprovalStatus::Pending) {
                throw ValidationException::withMessages(['design_review' => 'Hanya versi terbaru yang masih menunggu persetujuan dapat ditinjau.']);
            }

            if ($locked->status !== OrderStatus::WaitingApproval) {
                throw ValidationException::withMessages(['design_review' => 'Pesanan ini sedang tidak menunggu persetujuan desain.']);
            }

            $this->orders->ensureTransition($locked, $target);
            if (! $latest->forceFill([
                'approval_status' => $decision,
                'review_notes' => $notes,
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now(),
            ])->save()) {
                throw new RuntimeException('Keputusan desain gagal disimpan.');
            }

            if (! $locked->forceFill(['status' => $target])->save()) {
                throw new RuntimeException('Perubahan status pesanan gagal disimpan.');
            }
        });
    }

    private function lockLatestRevision(Order $order): ?DesignRevision
    {
        return $order->designRevisions()->orderByDesc('version')->lockForUpdate()->first();
    }

    private function originalFilename(UploadedFile $file): string
    {
        $name = str_replace(['/', '\\'], '_', mb_scrub($file->getClientOriginalName(), 'UTF-8'));

        return Str::substr(preg_replace('/[\x00-\x1F\x7F]/', '', $name), 0, 255);
    }
}
