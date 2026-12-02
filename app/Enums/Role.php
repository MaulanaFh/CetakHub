<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Designer = 'designer';
    case Inventory = 'inventory';
    case Production = 'production';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Designer => 'Desainer',
            self::Inventory => 'Persediaan',
            self::Production => 'Produksi',
        };
    }

    /** @return list<self> */
    public function manageableRoles(): array
    {
        return match ($this) {
            self::Owner => self::cases(),
            self::Admin => [self::Designer, self::Inventory, self::Production],
            default => [],
        };
    }
}
