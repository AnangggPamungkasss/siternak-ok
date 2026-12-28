<?php

namespace App\Http\Controllers;

use App\Models\Regency;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Controller Manajemen Pengguna & Role
 * SiTernak-OK (Sistem Pemantauan Kebuntingan Sapi)
 * Mengelola pendaftaran dan hak akses multi-role pengguna.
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
            'role' => 'nullable|in:admin_provinsi,admin_kabupaten_kota,inseminator,guest,kabid,kepala_dinas',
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
        $roleOptions = [
            ['value' => 'admin_provinsi', 'label' => 'Admin Provinsi'],
            ['value' => 'admin_kabupaten_kota', 'label' => 'Admin Kabupaten/Kota'],
            ['value' => 'inseminator', 'label' => 'Inseminator'],
            ['value' => 'kabid', 'label' => 'Kepala Bidang'],
            ['value' => 'kepala_dinas', 'label' => 'Kepala Dinas'],
            ['value' => 'guest', 'label' => 'Tamu'],
        ];

        return view('users.index', compact('users', 'regencies', 'search', 'roleOptions'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()?->hasRole('admin_provinsi'), 403);

        $user = auth()->user();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'roles' => 'required|array|min:1',
            'roles.*' => 'required|string|distinct|in:admin_provinsi,admin_kabupaten_kota,inseminator,guest,kabid,kepala_dinas',
            'regency_id' => 'nullable|exists:regencies,id',
            'password' => 'required|string|min:8|max:72',
            'phone' => 'nullable|string|max:30',
        ]);

        $roles = $this->validatedRoles($data['roles']);
        $regencyId = $this->resolveRegencyId($roles, $data['regency_id'] ?? null, $user);
        if ($user && $user->isAdminKabupaten() && ! in_array('admin_provinsi', $roles, true)) {
            $regencyId = $user->regency_id; // Lock otomatis ke Kabupaten Admin terkait
        }

        DB::transaction(fn () => User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'regency_id' => $regencyId,
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'is_active' => true,
        ])->syncRoles($roles));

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

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,'.$id,
            'roles' => 'required|array|min:1',
            'roles.*' => 'required|string|distinct|in:admin_provinsi,admin_kabupaten_kota,inseminator,guest,kabid,kepala_dinas',
            'regency_id' => 'nullable|exists:regencies,id',
            'password' => 'nullable|string|min:8|max:72',
            'phone' => 'nullable|string|max:30',
        ]);

        $roles = $this->validatedRoles($data['roles']);
        $regencyId = $this->resolveRegencyId($roles, $data['regency_id'] ?? null, $currentUser);
        if ($currentUser && $currentUser->isAdminKabupaten() && ! in_array('admin_provinsi', $roles, true)) {
            $regencyId = $currentUser->regency_id;
        }

        $data = [
            'name' => $data['name'],
            'email' => $data['email'],
            'regency_id' => $regencyId,
            'phone' => $data['phone'] ?? null,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
        }

        DB::transaction(function () use ($targetUser, $data, $roles) {
            $locked = User::query()->lockForUpdate()->findOrFail($targetUser->id);
            if (! in_array('inseminator', $roles, true) || User::normalizeWhatsappPhone($locked->phone) !== User::normalizeWhatsappPhone($data['phone'])) {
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
            'is_active' => ! $deactivate,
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

    private function validatedRoles(array $roles): array
    {
        $roles = array_values($roles);

        if (in_array('guest', $roles, true) && count($roles) > 1) {
            throw ValidationException::withMessages([
                'roles' => 'Role Tamu tidak dapat digabung dengan role lain.',
            ]);
        }

        if (in_array('admin_provinsi', $roles, true) && in_array('admin_kabupaten_kota', $roles, true)) {
            throw ValidationException::withMessages([
                'roles' => 'Pilih salah satu cakupan admin: provinsi atau kabupaten/kota.',
            ]);
        }

        if (array_intersect($roles, ['kabid', 'kepala_dinas']) && count($roles) > 1) {
            throw ValidationException::withMessages(['roles' => 'Gunakan satu peran khusus untuk pejabat persetujuan.']);
        }

        return $roles;
    }

    private function resolveRegencyId(array $roles, int|string|null $requestedRegencyId, ?User $currentUser): ?int
    {
        if (array_intersect($roles, ['admin_provinsi', 'kabid', 'kepala_dinas'])) {
            return null;
        }

        if ($currentUser?->isAdminKabupaten()) {
            return (int) $currentUser->regency_id;
        }

        $regencyId = $requestedRegencyId !== null && $requestedRegencyId !== ''
            ? (int) $requestedRegencyId
            : null;

        if (in_array('admin_kabupaten_kota', $roles, true) && $regencyId === null) {
            throw ValidationException::withMessages([
                'regency_id' => 'Pilih satu kabupaten/kota untuk role Admin Kabupaten/Kota.',
            ]);
        }

        return $regencyId;
    }
}
