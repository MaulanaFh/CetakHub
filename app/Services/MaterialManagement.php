<?php

namespace App\Services;

use App\Models\Material;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialManagement
{
    public function create(array $attributes): Material
    {
        try {
            return Material::create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicateName();
        }
    }

    public function update(Material $material, array $attributes): void
    {
        try {
            DB::transaction(function () use ($material, $attributes): void {
                $locked = Material::query()->lockForUpdate()->findOrFail($material->getKey());

                if ($locked->unit !== $attributes['unit']
                    && ($locked->orderMaterials()->exists() || $locked->stockMovements()->exists())) {
                    throw ValidationException::withMessages(['unit' => 'Satuan bahan tidak dapat diubah setelah memiliki kebutuhan pesanan atau riwayat stok.']);
                }

                if (Material::usesWholeUnits($attributes['unit']) && Material::hasFraction($locked->current_stock)) {
                    throw ValidationException::withMessages(['unit' => 'Saldo stok pecahan tidak dapat memakai satuan lembar atau buah.']);
                }

                $locked->update($attributes);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicateName();
        }
    }

    public function archive(Material $material): void
    {
        DB::transaction(function () use ($material): void {
            $locked = Material::withTrashed()->lockForUpdate()->findOrFail($material->getKey());

            if ($locked->trashed()) {
                return;
            }

            if ($locked->current_stock !== Material::ZERO_STOCK) {
                throw ValidationException::withMessages(['material' => 'Bahan hanya dapat diarsipkan saat saldo stok nol.']);
            }

            if ($locked->activeOrderMaterials()->exists()) {
                throw ValidationException::withMessages(['material' => 'Bahan masih dibutuhkan oleh pesanan aktif.']);
            }

            $locked->delete();
        }, 3);
    }

    public function restore(Material $material): void
    {
        DB::transaction(function () use ($material): void {
            $locked = Material::withTrashed()->lockForUpdate()->findOrFail($material->getKey());

            if ($locked->trashed()) {
                $locked->restore();
            }
        }, 3);
    }

    private function duplicateName(): ValidationException
    {
        return ValidationException::withMessages(['name' => 'Nama bahan sudah digunakan.']);
    }
}
