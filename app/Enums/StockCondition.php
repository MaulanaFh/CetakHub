<?php

namespace App\Enums;

enum StockCondition: string
{
    case Safe = 'safe';
    case Low = 'low';
    case Empty = 'empty';

    public function label(): string
    {
        return match ($this) {
            self::Safe => 'Stok aman',
            self::Low => 'Stok rendah',
            self::Empty => 'Stok habis',
        };
    }
}
