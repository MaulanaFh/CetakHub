<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $sqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        Schema::create('materials', function (Blueprint $table) use ($sqlite) {
            $table->id();
            $table->string('name')->unique();
            $table->string('unit');

            foreach (['current_stock', 'minimum_stock'] as $column) {
                if ($sqlite) {
                    // SQLite does not enforce unsigned or DECIMAL precision.
                    $table->rawColumn($column, "DECIMAL(14,3) NOT NULL DEFAULT 0
                        CHECK ($column BETWEEN 0 AND 99999999999.999 AND $column = ROUND($column, 3))");
                } else {
                    $table->decimal($column, 14, 3)->unsigned()->default(0);
                }
            }

            $table->timestamps();
            $table->softDeletes();
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
