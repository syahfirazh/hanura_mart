<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable()->after('qr_url');
            $table->string('proof_note', 255)->nullable()->after('proof_path');
            $table->timestamp('proof_submitted_at')->nullable()->after('proof_note');
            $table->timestamp('verified_at')->nullable()->after('proof_submitted_at');
            $table->unsignedBigInteger('verified_by')->nullable()->after('verified_at');
            $table->string('rejection_reason', 255)->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'proof_path',
                'proof_note',
                'proof_submitted_at',
                'verified_at',
                'verified_by',
                'rejection_reason',
            ]);
        });
    }
};