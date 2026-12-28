
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ربط أنواع التغليف بالألوان الموجودة في النظام
        Schema::create('wrapping_type_color', function (Blueprint $table) {
            $table->id();

            $table->foreignId('wrapping_type_id')
                ->constrained('wrapping_types')
                ->cascadeOnDelete();

            $table->foreignId('color_id')
                ->constrained('colors')
                ->restrictOnDelete();

            $table->unique(['wrapping_type_id', 'color_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wrapping_type_color');
    }
};
