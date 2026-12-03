<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Out = 'out';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Stok masuk',
            self::Out => 'Stok keluar',
        };
    }

    public function reverse(): self
    {
        return $this === self::In ? self::Out : self::In;
    }
}
