<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case InDesign = 'in_design';
    case WaitingApproval = 'waiting_approval';
    case WaitingMaterial = 'waiting_material';
    case ReadyProduction = 'ready_production';
    case InProduction = 'in_production';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pesanan baru',
            self::InDesign => 'Proses desain',
            self::WaitingApproval => 'Menunggu persetujuan',
            self::WaitingMaterial => 'Menunggu bahan',
            self::ReadyProduction => 'Siap produksi',
            self::InProduction => 'Dalam produksi',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    public function allowsCancellation(): bool
    {
        return in_array($this, [self::Pending, self::InDesign, self::WaitingApproval, self::WaitingMaterial], true);
    }

    public function canTransitionTo(self $target): bool
    {
        if ($target === self::Cancelled) {
            return $this->allowsCancellation();
        }

        return in_array($target, match ($this) {
            self::Pending => [self::InDesign],
            self::InDesign => [self::WaitingApproval],
            self::WaitingApproval => [self::InDesign, self::WaitingMaterial],
            self::WaitingMaterial => [self::ReadyProduction],
            self::ReadyProduction => [self::InProduction],
            self::InProduction => [self::Completed],
            self::Completed, self::Cancelled => [],
        }, true);
    }
}
