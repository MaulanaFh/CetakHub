<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $sqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        Schema::create('order_materials', function (Blueprint $table) use ($sqlite) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            if ($sqlite) {
                $table->rawColumn('quantity', 'DECIMAL(14,3) CHECK (quantity > 0 AND quantity <= 99999999999.999 AND quantity = ROUND(quantity, 3))');
            } else {
                $table->decimal('quantity', 14, 3)->unsigned();
            }
            $table->timestamps();
            $table->unique(['order_id', 'material_id']);
            $table->index('material_id');
        });

        if (! $sqlite) {
            DB::statement('ALTER TABLE order_materials ADD CONSTRAINT order_materials_quantity_positive CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_materials');
    }
};
