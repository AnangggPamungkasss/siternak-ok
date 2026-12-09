<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_page_settings', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('announcement', 250)->nullable();
            $table->string('hero_image')->nullable();
            $table->string('hero_alt', 160)->nullable();
            $table->timestamps();
        });

        DB::table('landing_page_settings')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_page_settings');
    }
};
