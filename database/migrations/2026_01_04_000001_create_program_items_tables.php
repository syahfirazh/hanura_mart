<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Barang KHUSUS program (bazar): daftar, harga, dan stok sendiri per program.
        // Sepenuhnya terpisah dari tabel products (produk online / POS toko).
        Schema::create('program_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('sku', 40)->nullable();
            $table->string('barcode', 40)->nullable()->index();
            $table->string('unit', 30)->default('pcs');
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('stock')->default(0);       // sisa stok bawaan saat ini
            $table->unsignedInteger('brought')->default(0);     // total yang dibawa (awal + tambahan)
            $table->string('image')->nullable();                // disk public
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
            $table->index(['program_id', 'is_active']);
        });

        Schema::create('program_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_item_id')->constrained('program_items')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('type', 15);                          // initial|in|out|adjustment|sale|return
            $table->integer('quantity');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // Promo program kini menempel pada BARANG PROGRAM (bukan produk toko). Data demo lama tidak dipertahankan.
        Schema::dropIfExists('program_promos');
        Schema::create('program_promos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('program_item_id')->constrained('program_items')->cascadeOnDelete();
            $table->string('type', 10);                          // percent | nominal
            $table->unsignedInteger('value');
            $table->boolean('is_active')->default(true);
            $table->string('note', 150)->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'program_item_id']);
        });

        // Baris pesanan program merujuk barang program; product_id (produk toko) menjadi opsional.
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('program_item_id')->nullable()->after('product_id')->constrained('program_items')->nullOnDelete();
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_item_id');
        });
        Schema::dropIfExists('program_promos');
        Schema::dropIfExists('program_stock_movements');
        Schema::dropIfExists('program_items');
        Schema::create('program_promos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('type', 10);
            $table->unsignedInteger('value');
            $table->boolean('is_active')->default(true);
            $table->string('note', 150)->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'product_id']);
        });
    }
};
