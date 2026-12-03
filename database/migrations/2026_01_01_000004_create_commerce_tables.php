<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();   // cash | qris
            $table->string('name', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Keranjang (tanpa login, dikenali lewat token sesi)
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('qty');
            $table->timestamps();
            $table->unique(['cart_id', 'product_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->string('access_token', 64);
            $table->string('channel', 10)->index();               // online | pos | pac
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();     // PAC pembeli
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();  // admin kasir POS
            $table->foreignId('warga_import_id')->nullable()->constrained('warga_imports')->nullOnDelete();
            $table->string('customer_name', 120)->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->text('shipping_address')->nullable();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->unsignedBigInteger('extra_fee')->default(0);
            $table->unsignedBigInteger('grand_total');
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('payment_status', 20)->default('pending'); // pending|paid|failed|expired|cancelled|refunded
            $table->string('fulfillment_status', 20)->default('pending');
            $table->unsignedBigInteger('cash_received')->nullable();
            $table->unsignedBigInteger('change_amount')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('stock_deducted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['payment_status', 'paid_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_name', 150);
            $table->string('product_sku', 40)->nullable();
            $table->string('unit', 30);
            $table->unsignedBigInteger('base_price');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('provider', 30);                      // midtrans | simulation | cash
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('pending');
            $table->string('provider_ref', 100)->nullable()->index();
            $table->text('qr_string')->nullable();
            $table->text('qr_url')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 40)->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('channel', 10);
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('success');
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });

        // Invoice otomatis dibuat saat pembayaran berhasil
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->dateTime('issued_at');
            $table->timestamps();
        });

        // Stok: product_id + (opsional) warehouse_id. warehouse_id NULL = stok toko/DPC.
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);   // initial|in|out|adjustment|sale_online|sale_pos|return|distribution
            $table->integer('quantity');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
            $table->index(['warehouse_id', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->text('description');
            $table->string('entity_type', 40)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'stock_movements', 'invoices', 'transactions', 'payments', 'order_items', 'orders',
                  'cart_items', 'carts', 'payment_methods'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
