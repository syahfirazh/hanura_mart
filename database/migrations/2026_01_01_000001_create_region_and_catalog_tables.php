<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master wilayah: dapil <- kecamatan (relasi dapat diubah admin lewat Pengaturan)
        Schema::create('dapils', function (Blueprint $table) {
            $table->id();
            $table->string('regency', 60)->default('Kabupaten Sukabumi');
            $table->unsignedTinyInteger('number');
            $table->string('name', 60);
            $table->unsignedSmallInteger('seats')->nullable();
            $table->timestamps();
            $table->unique(['regency', 'number']);
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('regency', 60)->default('Kabupaten Sukabumi');
            $table->string('name', 80);
            $table->foreignId('dapil_id')->nullable()->constrained('dapils')->nullOnDelete();
            $table->timestamps();
            $table->unique(['regency', 'name']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('icon', 40)->default('fa-wheat-awn');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('sku', 40)->nullable()->unique();
            $table->string('barcode', 40)->nullable()->index();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();                 // path relatif terhadap public/
            $table->string('unit', 30)->default('pcs');
            $table->unsignedBigInteger('price');                 // harga jual (Rp)
            $table->unsignedBigInteger('discount_price')->nullable();
            $table->unsignedInteger('stock')->default(0);        // stok toko/DPC (online & POS)
            $table->unsignedInteger('min_stock')->default(10);
            $table->boolean('is_active')->default(true);
            $table->boolean('sell_online')->default(true);       // tampil di website
            $table->boolean('sell_offline')->default(true);      // tampil di POS kasir
            $table->boolean('is_featured')->default(false);
            $table->softDeletes();
            $table->timestamps();
            $table->index('is_active');
            $table->index('name');
        });

        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('type', 10);                           // percent | nominal
            $table->unsignedInteger('value');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();   // batas total penggunaan (qty terjual)
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('promotion_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unique(['promotion_id', 'product_id']);
        });
    }

    public function down(): void
    {
        foreach (['promotion_products', 'promotions', 'products', 'categories', 'districts', 'dapils'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
