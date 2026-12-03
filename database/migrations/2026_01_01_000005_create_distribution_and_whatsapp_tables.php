<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Distribusi borongan: invoice PAC -> stokis
        Schema::create('distribution_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            // pending_confirmation | received | processing | shipping | delivered | cancelled
            $table->string('status', 25)->default('pending_confirmation')->index();
            $table->text('admin_note')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->dateTime('processing_at')->nullable();
            $table->dateTime('shipping_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('stock_deducted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('distribution_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_order_id')->constrained('distribution_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_name', 150);
            $table->string('unit', 30);
            $table->unsignedInteger('qty');
            $table->timestamps();
        });

        Schema::create('distribution_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_order_id')->constrained('distribution_orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 25)->nullable();
            $table->string('to_status', 25);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('shipment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_order_id')->constrained('distribution_orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('path', 255);            // disk private
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // WhatsApp broadcast (antrean + status per penerima)
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 12)->default('text');          // text | image | both
            $table->text('body')->nullable();
            $table->string('image_path', 255)->nullable();        // disk public
            $table->string('audience', 190)->nullable();          // ringkasan target
            $table->string('status', 15)->default('queued');      // queued | processing | done
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->timestamps();
        });

        Schema::create('whatsapp_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_message_id')->constrained('whatsapp_messages')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120)->nullable();
            $table->string('phone', 20);
            $table->string('status', 12)->default('queued');      // queued|sent|simulated|failed|skipped
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('response')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
            $table->index(['whatsapp_message_id', 'status']);
        });

        // Log notifikasi umum (OTP, invoice, status distribusi)
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index();
            $table->string('to', 40)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 15)->default('logged');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notification_logs', 'whatsapp_recipients', 'whatsapp_messages', 'shipment_proofs',
                  'distribution_status_histories', 'distribution_items', 'distribution_orders'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
