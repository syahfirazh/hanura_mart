<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('warga')) {
            return;
        }

        Schema::table('warga', function (Blueprint $table) {
            if (!Schema::hasColumn('warga', 'category')) {
                // personal = Personal / Pribadi | pac = Masuk ke PAC | membership = Keanggotaan
                $table->string('category', 25)->default('pac')->after('phone');
            }
            if (!Schema::hasColumn('warga', 'ktp_path')) {
                $table->string('ktp_path', 255)->nullable()->after('validation_status');
                $table->string('ktp_status', 20)->default('pending')->after('ktp_path');
                $table->string('ktp_note', 255)->nullable()->after('ktp_status');
                $table->foreignId('ktp_verified_by')->nullable()->after('ktp_note')->constrained('users')->nullOnDelete();
                $table->timestamp('ktp_verified_at')->nullable()->after('ktp_verified_by');
            }
        });

        // Jadikan pac_user_id nullable agar data personal / keanggotaan tidak harus bergantung ke PAC
        try {
            DB::statement('ALTER TABLE `warga` MODIFY `pac_user_id` BIGINT UNSIGNED NULL');
        } catch (\Throwable $e) {
            // Abaikan jika driver database berbeda atau sudah nullable
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('warga')) {
            return;
        }

        Schema::table('warga', function (Blueprint $table) {
            if (Schema::hasColumn('warga', 'ktp_verified_by')) {
                $table->dropConstrainedForeignId('ktp_verified_by');
            }
            foreach (['category', 'ktp_path', 'ktp_status', 'ktp_note', 'ktp_verified_at'] as $col) {
                if (Schema::hasColumn('warga', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};