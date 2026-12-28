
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

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('order_number', 30)->unique();

            $table->decimal('total_amount', 10, 2);

            $table->enum('payment_method', ['cash'])
                ->default('cash');

            $table->enum('payment_status', ['unpaid', 'paid'])
                ->default('unpaid');

            $table->enum('order_status', [
                'pending',
                'confirmed',
                'preparing',
                'ready',
                'completed',
                'cancelled'
            ])->default('pending');

            $table->enum('fulfillment_type', ['pickup'])
                ->default('pickup');

            $table->text('customer_note')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
