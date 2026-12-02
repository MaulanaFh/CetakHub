<?php

namespace App\Enums;

enum DesignApprovalStatus: string
{
    case Pending = 'pending';
    case RevisionNeeded = 'revision_needed';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::RevisionNeeded => 'Perlu revisi',
            self::Approved => 'Disetujui',
        };
    }
}
