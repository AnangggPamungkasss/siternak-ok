<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bull_straw_audits', function (Blueprint $table) {
            $table->id();
            // Keep the original identities even after a batch or account is deleted.
            $table->unsignedBigInteger('bull_straw_id');
            $table->text('straw_label');
            $table->unsignedBigInteger('user_id');
            $table->string('user_name');
            $table->string('action', 50);
            $table->json('field_changes');
            $table->dateTime('created_at');
            $table->index(['bull_straw_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bull_straw_audits');
    }
};
