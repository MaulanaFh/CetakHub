<?php

use App\Enums\StockMovementType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $sqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        Schema::create('stock_movements', function (Blueprint $table) use ($sqlite) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('reverses_id')->nullable()->unique()->constrained('stock_movements')->restrictOnDelete();
            $table->enum('type', array_column(StockMovementType::cases(), 'value'));
            foreach (['quantity', 'stock_before', 'stock_after'] as $column) {
                if ($sqlite) {
                    $lowerBound = $column === 'quantity' ? '>' : '>=';
                    $table->rawColumn($column, "DECIMAL(14,3) CHECK ($column $lowerBound 0 AND $column <= 99999999999.999 AND $column = ROUND($column, 3))");
                } else {
                    $table->decimal($column, 14, 3)->unsigned();
                }
            }
            $table->text('notes');
            $table->string('idempotency_key', 80)->unique();
            $table->timestamps();
            $table->unique(['order_id', 'material_id']);
            $table->index(['material_id', 'created_at']);
            $table->index('user_id');
            $table->index('created_at');
        });

        if (! $sqlite) {
            DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_quantity_positive CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
