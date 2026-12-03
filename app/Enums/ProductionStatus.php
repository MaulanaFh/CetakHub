<?php

namespace App\Enums;

enum ProductionStatus: string
{
    case WaitingQueue = 'waiting_queue';
    case Printing = 'printing';
    case Finishing = 'finishing';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::WaitingQueue => 'Menunggu antrean',
            self::Printing => 'Proses cetak',
            self::Finishing => 'Finishing',
            self::Completed => 'Selesai',
        };
    }

    public function orderStatus(): OrderStatus
    {
        return match ($this) {
            self::WaitingQueue => OrderStatus::ReadyProduction,
            self::Printing, self::Finishing => OrderStatus::InProduction,
            self::Completed => OrderStatus::Completed,
        };
    }

    public function next(): ?self
    {
        return self::cases()[$this->position() + 1] ?? null;
    }

    /** @return list<self> */
    public function history(): array
    {
        return array_slice(self::cases(), 0, $this->position() + 1);
    }

    public function actionLabel(): string
    {
        return match ($this) {
            self::Printing => 'Mulai cetak',
            self::Finishing => 'Mulai finishing',
            self::Completed => 'Selesaikan produksi',
            self::WaitingQueue => 'Masuk antrean',
        };
    }

    private function position(): int
    {
        return array_search($this, self::cases(), true);
    }
}
