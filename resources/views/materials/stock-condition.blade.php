<span @class([
    'inline-block rounded px-2 py-1 text-sm font-semibold',
    'bg-green-100 text-green-800' => $material->stock_condition === \App\Enums\StockCondition::Safe,
    'bg-amber-100 text-amber-900' => $material->stock_condition === \App\Enums\StockCondition::Low,
    'bg-red-100 text-red-800' => $material->stock_condition === \App\Enums\StockCondition::Empty,
])>{{ $material->stock_condition->label() }}</span>
