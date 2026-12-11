<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bull_straws', function (Blueprint $table) {
            if (!Schema::hasColumn('bull_straws', 'stock')) {
                $table->unsignedInteger('stock')->default(0)->after('producer');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bull_straws', function (Blueprint $table) {
            if (Schema::hasColumn('bull_straws', 'stock')) {
                $table->dropColumn('stock');
            }
        });
    }
};
