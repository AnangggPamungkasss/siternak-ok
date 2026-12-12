<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gatewa_events', function (Blueprint $table) {
            $table->id();
            $table->char('event_key', 64)->unique();
            $table->string('event', 32);
            $table->string('device_id');
            $table->string('message_id')->index();
            $table->string('client_msg_id')->nullable()->index();
            $table->string('remote_jid');
            $table->string('push_name')->nullable();
            $table->longText('body')->nullable();
            $table->string('status')->nullable();
            $table->unsignedTinyInteger('ack')->nullable();
            $table->text('error')->nullable();
            $table->json('payload');
            $table->timestamp('received_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gatewa_events');
    }
};
