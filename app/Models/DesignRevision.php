<?php

namespace App\Models;

use App\Enums\DesignApprovalStatus;
use Database\Factories\DesignRevisionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignRevision extends Model
{
    /** @use HasFactory<DesignRevisionFactory> */
    use HasFactory;

    public const DISK = 'designs';

    protected $attributes = ['approval_status' => DesignApprovalStatus::Pending->value];

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'approval_status' => DesignApprovalStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
