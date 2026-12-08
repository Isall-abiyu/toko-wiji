<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_number', 32)->unique();
            $table->string('recipient_name', 100);
            $table->string('recipient_phone', 30);
            $table->string('recipient_email', 150)->nullable();
            $table->string('delivery_method', 20)->default('pickup'); // pickup | delivery
            $table->text('delivery_address')->nullable();
            $table->decimal('customer_lat', 10, 7)->nullable();
            $table->decimal('customer_lng', 10, 7)->nullable();
            $table->string('payment_method', 30)->default('bayar_di_toko'); // bayar_di_toko | cod
            $table->text('note')->nullable();

            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_rate', 6, 4)->default(0.0050); // 0.5%
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('shipping_distance', 8, 3)->nullable(); // kilometer
            $table->decimal('shipping_rate_per_km', 10, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);

            $table->string('status', 30)->default('menunggu')->index();
            $table->boolean('admin_seen')->default(false)->index();
            $table->timestamp('completed_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
