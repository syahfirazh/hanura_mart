<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'sell_pac')) {
                $table->boolean('sell_pac')->default(false)->after('sell_offline');
            }
        });

        Schema::table('promotions', function (Blueprint $table) {
            if (!Schema::hasColumn('promotions', 'audience')) {
                $table->string('audience', 20)->default('general')->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'sell_pac')) {
                $table->dropColumn('sell_pac');
            }
        });

        Schema::table('promotions', function (Blueprint $table) {
            if (Schema::hasColumn('promotions', 'audience')) {
                $table->dropColumn('audience');
            }
        });
    }
};