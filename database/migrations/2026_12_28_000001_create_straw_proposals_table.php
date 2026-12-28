<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('straw_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regency_id')->constrained();
            $table->string('letter', 100);
            $table->date('letter_date');
            $table->unique(['regency_id', 'letter']);
            $table->json('items');
            $table->string('status')->default('diajukan');
            $table->json('history');
            $table->timestamps();
        });
        foreach (['kabid', 'kepala_dinas'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('straw_proposals');
    }
};
