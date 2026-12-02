<?php

use App\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('customer_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->index()->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('size')->nullable();
            $table->string('requested_material')->nullable();
            $table->string('finishing')->nullable();
            $table->unsignedInteger('quantity');
            $table->date('deadline')->index();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default(OrderStatus::Pending->value)->index();
            $table->foreignId('cancelled_by')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
