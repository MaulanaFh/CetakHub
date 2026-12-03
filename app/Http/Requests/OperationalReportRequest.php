<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Enums\StockMovementType;
use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OperationalReportRequest extends FormRequest
{
    public function rules(): array
    {
        $reportRules = match ($this->route()->getName()) {
            'reports.orders' => [
                'status' => ['nullable', Rule::enum(OrderStatus::class)],
                'q' => ['nullable', 'string', 'max:255'],
            ],
            'reports.stock' => [
                'material_id' => ['nullable', 'integer', 'min:1', Rule::exists(Material::class, 'id')],
                'type' => ['nullable', Rule::enum(StockMovementType::class)],
                'movement_id' => ['nullable', 'integer', 'min:1'],
            ],
            'reports.production' => [
                'stage' => ['nullable', Rule::enum(ProductionStatus::class)],
                'q' => ['nullable', 'string', 'max:255'],
            ],
        };

        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
            ...$reportRules,
        ];
    }

    public function filters(): array
    {
        $filters = array_filter($this->validated(), fn ($value) => $value !== null);

        if (! isset($filters['from']) && ! isset($filters['to'])) {
            $today = today(config('app.timezone'))->toImmutable();
            $filters['from'] = $today->subDays(29)->toDateString();
            $filters['to'] = $today->toDateString();
        }

        return $filters;
    }

    public function attributes(): array
    {
        return [
            'from' => 'tanggal awal',
            'to' => 'tanggal akhir',
            'q' => 'pencarian',
            'material_id' => 'bahan',
            'type' => 'jenis pergerakan',
            'movement_id' => 'nomor transaksi',
            'stage' => 'tahap produksi',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route($this->route()->getName());
    }
}
