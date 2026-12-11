<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $roles = collect(['admin', 'operator', 'guest'])->mapWithKeys(
            fn (string $name) => [$name => Role::findOrCreate($name, 'web')->getKey()]
        );

        if (!Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::table('users')->select('id', 'role')->chunkById(500, function ($users) use ($roles) {
            DB::table(config('permission.table_names.model_has_roles'))->insertOrIgnore(
                $users->map(fn ($user) => [
                    'role_id' => $roles[match (strtolower(trim((string) $user->role))) {
                        'admin', 'admin_provinsi', 'admin_kabupaten', 'admin_kabupaten_kota', 'admin_kabkota' => 'admin',
                        'operator', 'inseminator' => 'operator',
                        default => 'guest',
                    }],
                    'model_type' => User::class,
                    'model_id' => $user->id,
                ])->all()
            );
        });

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }

    public function down(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('role')->default('guest'));
        }

        foreach (['guest', 'operator', 'admin'] as $name) {
            DB::table('users')->whereIn('id', DB::table(config('permission.table_names.model_has_roles'))
                ->select('model_id')->where('model_type', User::class)
                ->where('role_id', Role::findByName($name, 'web')->getKey()))
                ->update(['role' => $name]);
        }
    }
};
