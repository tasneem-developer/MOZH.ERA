
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_bouquet_flowers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('design_id')
                ->constrained('custom_bouquet_designs')
                ->cascadeOnDelete();

            $table->foreignId('flower_variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete();

            $table->string('flower_name', 150);
            $table->string('color_name', 100);
            $table->string('size_name', 50);

            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 10, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_bouquet_flowers');
    }
};
