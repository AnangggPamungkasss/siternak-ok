<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Cow;
use App\Models\Calf;
use App\Models\LandingPageSetting;
use App\Models\PregnancyRecord;

class AuthController extends Controller
{
    /**
     * Tampilan Landing Page / Home Utama (Disesuaikan Per-Role)
     */
    public function showHome(Request $request)
    {
        $user = Auth::user();

        if ($user && $user->isAdminKabupaten()) {
            $totalCows = Cow::where('regency_id', $user->regency_id)->count();
            $totalCalves = Calf::whereHas('cow', fn($q) => $q->where('regency_id', $user->regency_id))->count();
            $totalIb = PregnancyRecord::whereHas('cow', fn($q) => $q->where('regency_id', $user->regency_id))->count();
            $totalFarmers = \App\Models\Farmer::where('regency_id', $user->regency_id)->count();
            $totalInseminators = \App\Models\User::role('inseminator')->where('regency_id', $user->regency_id)->count();
        } elseif ($user && $user->isOperator()) {
            $totalCows = Cow::forOperator($user)->count();
            $totalCalves = Calf::whereHas('cow', fn($q) => $q->forOperator($user))->count();
            $totalIb = PregnancyRecord::where('operator_id', $user->id)->count();
            $totalFarmers = \App\Models\Farmer::count();
            $totalInseminators = \App\Models\User::role('inseminator')->count();
        } else {
            $totalCows = Cow::count();
            $totalCalves = Calf::count();
            $totalIb = PregnancyRecord::count();
            $totalFarmers = \App\Models\Farmer::count();
            $totalInseminators = \App\Models\User::role('inseminator')->count();
        }

        if (!$user?->canOperate() || ($user->isAdminProvinsi() && $request->boolean('preview'))) {
            $landing = LandingPageSetting::find(LandingPageSetting::PUBLIC_PAGE_ID);

            return view('landing', compact('landing', 'totalCows', 'totalCalves', 'totalIb'));
        }

        return view('home', compact('totalCows', 'totalCalves', 'totalIb', 'totalFarmers', 'totalInseminators'));
    }

    /**
     * Akses Langsung Publik Mode Pelihat (Read-Only) ke fitur tertentu
     */
    public function guestAccess(Request $request)
    {
        $target = $request->query('target', 'dashboard');
        $validTargets = ['dashboard', 'cows.index', 'reports.index', 'calves.index'];
        if (!in_array($target, $validTargets)) {
            $target = 'dashboard';
        }

        return redirect()->route($target);
    }

    public function showLogin()
    {
        if (Auth::check() && !Auth::user()->isGuest()) {
            return redirect()->route('dashboard');
        }

        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|max:1024',
            'login_role' => 'nullable|in:admin_provinsi,admin_kabupaten,inseminator',
        ]);

        $credentials = [
            'email' => $validated['email'],
            'password' => $validated['password'],
        ];
        $loginRole = $validated['login_role'] ?? null;

        if ($credentials['password'] === 'password') {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
                ->withInput($request->only('email', 'login_role'));
        }

        $candidate = User::where('email', $credentials['email'])->first();

        if ($candidate && !$candidate->is_active) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak cocok.',
            ])->withInput($request->only('email', 'login_role'));
        }

        if ($candidate && Hash::check($credentials['password'], $candidate->password) && $loginRole) {
            $actualRoleKey = match (true) {
                $candidate->isAdminProvinsi() => 'admin_provinsi',
                $candidate->isAdminKabupaten() => 'admin_kabupaten',
                $candidate->isOperator() => 'inseminator',
                default => null,
            };

            if ($actualRoleKey !== $loginRole) {
                $roleLabels = [
                    'admin_provinsi' => 'Role 1 · Admin Provinsi',
                    'admin_kabupaten' => 'Role 2 · Admin Kabupaten/Kota (Recorder Dinas)',
                    'inseminator' => 'Role 3 · Inseminator (Mobile-First)',
                ];
                $actualLabel = $roleLabels[$actualRoleKey] ?? $candidate->getRoleBadgeText();

                return back()->withErrors([
                    'email' => "Akun ini terdaftar sebagai {$actualLabel}. Silakan pilih pintu login {$actualLabel} di atas.",
                ])->withInput($request->only('email', 'login_role'));
            }
        }

        $remember = ($candidate && $candidate->isOperator()) ? false : $request->boolean('remember');

        if (Auth::attempt($credentials + ['is_active' => true], $remember)) {
            $request->session()->regenerate();

            $user = Auth::user();
            $loginAt = now();

            if ($user->isOperator()) {
                $expiresAt = $loginAt->copy()->addHours(User::OPERATOR_SESSION_HOURS);

                $user->update([
                    'last_login_at' => $loginAt,
                    'login_expires_at' => $expiresAt,
                ]);

                session([
                    'operator_login_at' => $loginAt->timestamp,
                    'operator_expires_at' => $expiresAt->timestamp,
                    'just_logged_in_notify' => true,
                ]);

                return redirect()->intended(route('dashboard'))
                    ->with(
                        'success',
                        'Selamat bertugas di lapangan, ' . $user->name . '! Sesi login Inseminator berlaku selama 8 jam (berakhir pukul ' . $expiresAt->format('H:i') . ' WITA). Notifikasi peramban ponsel telah diaktifkan.'
                    );
            }

            $user->update([
                'last_login_at' => $loginAt,
                'login_expires_at' => null,
            ]);

            session(['just_logged_in_notify' => true]);

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak cocok.',
        ])->withInput($request->only('email', 'login_role'));
    }

    public function guestLogin(Request $request)
    {
        return $this->guestAccess($request);
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            Auth::user()->update(['login_expires_at' => null]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah keluar dari akun pengguna.');
    }
}
