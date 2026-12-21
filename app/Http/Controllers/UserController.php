<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Regency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Controller Manajemen Pengguna & Role
 * SiTernak-OK (Sistem Pemantauan Kebuntingan Sapi)
 * Mengelola pendaftaran dan hak akses role Pengguna (Administrasi Provinsi, Admin Kabupaten, Operator, Tamu).
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()?->hasRole('admin_provinsi'), 403);

        $user = auth()->user();
        $query = User::with(['regency', 'roles'])->latest();

        // Scope isolasi Admin Kabupaten / Kota
        if ($user && $user->isAdminKabupaten()) {
            $query->where('regency_id', $user->regency_id);
        }

        $search = trim($request->validate([
            'search' => 'nullable|string|max:150',
            'role' => 'nullable|in:admin_provinsi,admin_kabupaten_kota,inseminator,guest',
        ])['search'] ?? '');
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($roles) => $roles->where('name', $request->input('role')));
        }
        $users = $query->paginate(20)->withQueryString();

        $regencies = ($user && $user->isAdminKabupaten())
            ? Regency::where('id', $user->regency_id)->get()
            : Regency::all();

        return view('users.index', compact('users', 'regencies', 'search'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()?->hasRole('admin_provinsi'), 403);

        $user = auth()->user();

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,operator,admin_operator',
            'regency_id' => 'nullable|exists:regencies,id',
            'password' => 'required|string|min:12|max:72',
            'phone' => 'nullable|string',
        ]);

        $regencyId = $request->regency_id ?: null;
        if ($user && $user->isAdminKabupaten()) {
            $regencyId = $user->regency_id; // Lock otomatis ke Kabupaten Admin terkait
        }

        DB::transaction(fn () => User::create([
            'name' => $request->name,
            'email' => $request->email,
            'regency_id' => $regencyId,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'is_active' => true,
        ])->assignRole($this->assignedRoles($request->role, $regencyId)));

        return back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()?->hasRole('admin_provinsi'), 403);

        $currentUser = auth()->user();
        $targetUser = User::findOrFail($id);

        if ($currentUser && $currentUser->isAdminKabupaten() && $targetUser->regency_id != $currentUser->regency_id) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah data user dari wilayah lain.');
        }

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,' . $id,
            'role' => 'required|in:admin,operator,admin_operator',
            'regency_id' => 'nullable|exists:regencies,id',
            'password' => 'nullable|string|min:12|max:72',
            'phone' => 'nullable|string',
        ]);

        $regencyId = $request->regency_id ?: null;
        if ($currentUser && $currentUser->isAdminKabupaten()) {
            $regencyId = $currentUser->regency_id;
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'regency_id' => $regencyId,
            'phone' => $request->phone,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        DB::transaction(function () use ($targetUser, $data, $request, $regencyId) {
            $locked = User::query()->lockForUpdate()->findOrFail($targetUser->id);
            $roles = $this->assignedRoles($request->role, $regencyId);
            if (!in_array('inseminator', $roles, true) || User::normalizeWhatsappPhone($locked->phone) !== User::normalizeWhatsappPhone($data['phone'])) {
                $data['whatsapp_notifications_enabled'] = false;
                $data['whatsapp_opt_in_at'] = null;
            }
            $locked->update($data);
            $locked->syncRoles($roles);
        });
        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus($id)
    {
        abort_unless(auth()->user()?->hasRole('admin_provinsi'), 403);

        $currentUser = auth()->user();
        $targetUser = User::findOrFail($id);

        if ($targetUser->id === $currentUser->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $deactivate = (bool) $targetUser->is_active;
        $targetUser->update([
            'is_active' => !$deactivate,
            'login_expires_at' => $deactivate ? null : $targetUser->login_expires_at,
            'remember_token' => $deactivate ? Str::random(60) : $targetUser->remember_token,
        ]);

        if ($deactivate && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $targetUser->id)->delete();
        }

        return back()->with('success', $deactivate
            ? 'Akun pengguna berhasil dinonaktifkan.'
            : 'Akun pengguna berhasil diaktifkan kembali.');
    }

    private function assignedRoles(string $role, ?int $regencyId): array
    {
        $admin = $regencyId === null ? 'admin_provinsi' : 'admin_kabupaten_kota';

        return match ($role) {
            'admin' => [$admin],
            'operator' => ['inseminator'],
            'admin_operator' => [$admin, 'inseminator'],
        };
    }
}
