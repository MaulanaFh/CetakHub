<?php

namespace App\Support;

use App\Models\Material;
use Illuminate\Validation\ValidationException;

final class StockQuantity
{
    public const MAX = 99_999_999_999_999;

    private const DECIMAL_PATTERN = '/\A[0-9]{1,11}(?:\.[0-9]{1,3})?\z/';

    public const DECIMAL_RULE = 'regex:'.self::DECIMAL_PATTERN;

    public static function requestInput(mixed $value): mixed
    {
        return is_int($value) || (is_float($value) && is_finite($value))
            ? json_encode($value, JSON_THROW_ON_ERROR)
            : $value;
    }

    public static function units(string $quantity): int
    {
        [$whole, $fraction] = array_pad(explode('.', $quantity, 2), 2, '');

        return (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
    }

    public static function decimal(int $units): string
    {
        return sprintf('%d.%03d', intdiv($units, 1000), $units % 1000);
    }

    public static function validate(string $quantity, Material $material): int
    {
        if (! preg_match(self::DECIMAL_PATTERN, $quantity)) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah harus memiliki maksimal 11 digit sebelum titik dan 3 angka desimal.']);
        }

        $units = self::units($quantity);

        if ($units <= 0 || $units > self::MAX) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah harus lebih dari nol dan paling banyak 99999999999.999.']);
        }

        if (Material::usesWholeUnits($material->unit) && $units % 1000 !== 0) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah dalam satuan lembar atau buah harus berupa bilangan bulat.']);
        }

        return $units;
    }
}
