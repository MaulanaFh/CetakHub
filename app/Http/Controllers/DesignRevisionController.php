<?php

namespace App\Http\Controllers;

use App\Enums\DesignApprovalStatus;
use App\Http\Requests\ReviewDesignRequest;
use App\Http\Requests\UploadDesignRequest;
use App\Models\DesignRevision;
use App\Models\Order;
use App\Services\DesignManagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DesignRevisionController extends Controller
{
    public function store(UploadDesignRequest $request, Order $order, DesignManagement $designs): RedirectResponse
    {
        $designs->upload($order, $request->user(), $request->file('design_file'), $request->validated('notes'));

        return to_route('orders.show', $order)->with('success', 'Desain berhasil diunggah dan menunggu persetujuan.');
    }

    public function approve(ReviewDesignRequest $request, Order $order, DesignRevision $designRevision, DesignManagement $designs): RedirectResponse
    {
        $designs->review($order, $designRevision, $request->user(), DesignApprovalStatus::Approved, $request->validated('review_notes'));

        return to_route('orders.show', $order)->with('success', 'Persetujuan desain berhasil dicatat.');
    }

    public function requestRevision(ReviewDesignRequest $request, Order $order, DesignRevision $designRevision, DesignManagement $designs): RedirectResponse
    {
        $designs->review($order, $designRevision, $request->user(), DesignApprovalStatus::RevisionNeeded, $request->validated('review_notes'));

        return to_route('orders.show', $order)->with('success', 'Permintaan revisi berhasil dicatat.');
    }

    public function download(Order $order, DesignRevision $designRevision): StreamedResponse
    {
        abort_unless(preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\.(?:pdf|png|jpe?g)\z/', $designRevision->file_path) === 1,
            404, 'File desain tidak tersedia.');

        try {
            $stream = Storage::disk(DesignRevision::DISK)->readStream($designRevision->file_path);
        } catch (FilesystemException) {
            abort(404, 'File desain tidak tersedia.');
        }

        abort_unless(is_resource($stream), 404, 'File desain tidak tersedia.');

        return response()->streamDownload(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $designRevision->original_filename, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
