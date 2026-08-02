<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('customer_email');
            $table->string('status', 20)->index();
            $table->string('address_line1');
            $table->string('address_city');
            $table->char('address_country', 2);
            $table->char('currency', 3);
            $table->string('payment_reference')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamp('placed_at');
            $table->timestamps();
        });

        Schema::create('order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('sku');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_lines');
        Schema::dropIfExists('orders');
    }
};
