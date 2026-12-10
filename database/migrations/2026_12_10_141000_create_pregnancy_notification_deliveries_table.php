<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pregnancy_notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('stage');
            $table->string('channel', 24)->default('browser');
            $table->string('status', 24)->default('queued');
            $table->json('payload')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(
                ['pregnancy_record_id', 'recipient_id', 'stage', 'channel'],
                'pregnancy_notification_delivery_once'
            );
            $table->index(['recipient_id', 'channel', 'status'], 'pnd_recipient_channel_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pregnancy_notification_deliveries');
    }
};
