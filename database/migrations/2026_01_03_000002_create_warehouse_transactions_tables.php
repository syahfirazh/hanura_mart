<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dokumen gudang (Kasir Gudang): barang keluar ke PAC / DPC atau barang masuk.
        // Setiap dokumen = "Invoice Stokis" yang dapat dicetak sebagai bukti.
        Schema::create('warehouse_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();     // stokis pembuat
            $table->string('type', 5);                                                           // in | out
            $table->string('destination_type', 5)->nullable();                                   // pac | dpc (untuk out)
            $table->foreignId('pac_user_id')->nullable()->constrained('users')->nullOnDelete();  // PAC tujuan
            $table->foreignId('distribution_order_id')->nullable()->constrained('distribution_orders')->nullOnDelete(); // pesanan borongan terkait
            $table->string('source_note', 150)->nullable();                                      // asal barang (untuk in)
            $table->text('note')->nullable();
            $table->unsignedInteger('total_qty')->default(0);
            $table->timestamps();
            $table->index(['warehouse_id', 'created_at']);
            $table->index(['type', 'destination_type']);
        });

        Schema::create('warehouse_transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_transaction_id')->constrained('warehouse_transactions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_name', 150);
            $table->string('unit', 30);
            $table->unsignedInteger('qty');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_transaction_items');
        Schema::dropIfExists('warehouse_transactions');
    }
};
