<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inseminator_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('report_year');
            $table->string('regency', 80);
            $table->string('recipient', 100);
            $table->string('recipient_type', 30);
            $table->string('breed', 40);
            $table->unsignedInteger('received');
            $table->unsignedInteger('historical_usage');
            $table->unsignedInteger('new_usage')->default(0);
            $table->unique(['report_year', 'regency', 'recipient', 'breed'], 'inseminator_stock_identity');
        });
        Schema::table('pregnancy_records', function (Blueprint $table) {
            $table->foreignId('inseminator_stock_id')->nullable()->constrained('inseminator_stocks');
        });
    }

    public function down(): void
    {
        Schema::table('pregnancy_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inseminator_stock_id');
        });
        Schema::dropIfExists('inseminator_stocks');
    }
};
