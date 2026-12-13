<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warga_import_rows', function (Blueprint $table) {
            $table->string('ktp_path')->nullable()->after('phone');
            $table->string('ktp_check_note')->nullable()->after('ktp_path');
        });

        Schema::table('warga', function (Blueprint $table) {
            $table->string('ktp_path')->nullable()->after('validation_status');
            $table->string('ktp_status', 20)->default('pending')->after('ktp_path'); // pending | verified | rejected
            $table->string('ktp_note', 255)->nullable()->after('ktp_status');
            $table->foreignId('ktp_verified_by')->nullable()->after('ktp_note')->constrained('users')->nullOnDelete();
            $table->timestamp('ktp_verified_at')->nullable()->after('ktp_verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('warga', function (Blueprint $table) {
            $table->dropForeign(['ktp_verified_by']);
            $table->dropColumn([
                'ktp_path',
                'ktp_status',
                'ktp_note',
                'ktp_verified_by',
                'ktp_verified_at',
            ]);
        });

        Schema::table('warga_import_rows', function (Blueprint $table) {
            $table->dropColumn([
                'ktp_path',
                'ktp_check_note',
            ]);
        });
    }
};