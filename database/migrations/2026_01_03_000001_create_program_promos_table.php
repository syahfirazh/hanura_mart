<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Promo KHUSUS program (terpisah dari promo toko). Satu promo per produk per program.
        Schema::create('program_promos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('type', 10);                       // percent | nominal
            $table->unsignedInteger('value');
            $table->boolean('is_active')->default(true);
            $table->string('note', 150)->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_promos');
    }
};
