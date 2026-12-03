<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warga', function (Blueprint $table) {
            if (!Schema::hasColumn('warga', 'is_repeat')) {
                $table->boolean('is_repeat')->default(false)->after('validation_status');
            }
            if (!Schema::hasColumn('warga', 'repeat_count')) {
                $table->unsignedInteger('repeat_count')->default(1)->after('is_repeat');
            }
            $table->dropForeign(['pac_user_id']);
            $table->dropUnique(['pac_user_id', 'nik_hash']);
            $table->foreign('pac_user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['pac_user_id', 'nik_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('warga', function (Blueprint $table) {
            $table->dropIndex(['pac_user_id', 'nik_hash']);
            $table->unique(['pac_user_id', 'nik_hash']);
            if (Schema::hasColumn('warga', 'repeat_count')) {
                $table->dropColumn('repeat_count');
            }
            if (Schema::hasColumn('warga', 'is_repeat')) {
                $table->dropColumn('is_repeat');
            }
        });
    }
};