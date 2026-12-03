<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Program = event partai di daerah (tanggal & lokasi diatur admin). Punya kasir (POS) sendiri.
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('venue', 150);                          // nama tempat
            $table->foreignId('district_id')->constrained('districts')->restrictOnDelete();
            $table->foreignId('dapil_id')->nullable()->constrained('dapils')->nullOnDelete();
            $table->text('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->string('pic_name', 120)->nullable();           // penanggung jawab lapangan
            $table->string('pic_phone', 20)->nullable();
            $table->string('status', 12)->default('active')->index(); // draft | active | finished | cancelled
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Penjualan kasir program ditandai program_id + channel "program" (terpisah dari POS biasa)
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()->after('warga_import_id')->constrained('programs')->nullOnDelete();
            $table->index('program_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
        });
        Schema::dropIfExists('programs');
    }
};
