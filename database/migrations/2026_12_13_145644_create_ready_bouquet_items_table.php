
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ready_bouquet_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bouquet_product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('flower_variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity');

            $table->unique(
                ['bouquet_product_id', 'flower_variant_id'],
                'ready_bouquet_items_unique'
            );

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ready_bouquet_items');
    }
};
