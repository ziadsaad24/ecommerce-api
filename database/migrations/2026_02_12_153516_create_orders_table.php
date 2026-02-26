<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // when user is deleted, delete the order as well
            $table->string('status')->default('pending'); // pending, processing, completed, cancelled
            $table->string('shipping_address');
            $table->string('shipping_name');
            $table->string('shipping_phone');
            $table->string("shipping_state")->nullable();
            $table->string("shipping_city");
            $table->string("shipping_zip");
            $table->string("shipping_country");
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('payment_method')->default('cash_on_delivery'); // cash_on_delivery, credit_card, paypal
            $table->string('payment_status')->default('pending'); // pending, paid, failed
            $table->string('order_number')->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
