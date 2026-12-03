<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembeli umum (tanpa akun). NIK dienkripsi + hash untuk pencarian.
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('nik');
            $table->string('nik_hash', 64)->unique();
            $table->string('nik_last4', 4);
            $table->string('phone', 20)->index();
            $table->boolean('wa_consent')->default(false);
            $table->timestamp('wa_consent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('channel', 20)->default('whatsapp');
            $table->boolean('granted');
            $table->text('consent_text');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
        });

        // Profil PAC (koordinator pembelian borongan)
        Schema::create('pac_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('pac_name', 120);                       // nama PAC / wilayah
            $table->string('coordinator_name', 120);
            $table->string('phone', 20);
            $table->foreignId('district_id')->constrained('districts')->restrictOnDelete();
            $table->foreignId('dapil_id')->nullable()->constrained('dapils')->nullOnDelete();
            $table->text('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->boolean('wa_consent')->default(false);
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamps();
        });

        // Stokis = akun pengelola; satu akun = satu gudang
        Schema::create('stokis_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('stokis_name', 120);
            $table->string('phone', 20);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->foreignId('district_id')->constrained('districts')->restrictOnDelete();
            $table->foreignId('dapil_id')->nullable()->constrained('dapils')->nullOnDelete();
            $table->text('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('warehouse_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('qty')->default(0);
            $table->timestamps();
            $table->unique(['warehouse_id', 'product_id']);
        });

        // OTP verifikasi riwayat pembelian (kode disimpan sebagai hash)
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['otp_codes', 'warehouse_stocks', 'warehouses', 'stokis_profiles', 'pac_profiles', 'consent_records', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
