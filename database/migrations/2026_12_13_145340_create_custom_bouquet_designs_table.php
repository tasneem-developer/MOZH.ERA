
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_bouquet_designs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('wrapping_type_id')
                ->constrained('wrapping_types')
                ->restrictOnDelete();

            $table->foreignId('wrapping_color_id')
                ->constrained('colors')
                ->restrictOnDelete();

            $table->string('wrapping_type_name', 100);
            $table->string('wrapping_color_name', 100);
            $table->decimal('wrapping_price', 10, 2);
            $table->decimal('total_price', 10, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_bouquet_designs');
    }
};
