<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('straw_usage_records', function (Blueprint $table) {
            $table->unsignedSmallInteger('report_year');
            $table->unsignedInteger('source_row');
            $table->string('officer_name')->index();
            $table->date('insemination_date')->nullable();
            $table->unsignedTinyInteger('insemination_number');
            $table->string('kode_batch')->nullable();
            $table->string('kode_bull')->nullable();
            $table->string('breed');
            $table->string('regency');
            $table->string('district')->nullable();
            $table->string('village')->nullable();
            $table->string('producer')->nullable();
            $table->primary(['report_year', 'source_row']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('straw_usage_records');
    }
};
