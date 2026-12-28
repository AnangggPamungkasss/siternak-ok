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
    private const LOCAL_DEMO_EMAILS = [
        'admin_provinsi' => 'demo.provinsi@example.test',
        'admin_kabupaten' => 'demo.kabupaten@example.test',
        'inseminator' => 'demo.inseminator@example.test',
    ];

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
        } elseif ($user && $user->isOperator() && !$user->isAdmin()) {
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

            $status = null;
            if ($request->isMethod('post')) {
                $nik = $request->input('cow_nik');
                $cow = is_string($nik) && strlen($nik) <= 80 && filled($nik)
                    ? Cow::where('cow_nik', $nik)->first(['current_status', 'health_status'])
                    : null;
                $status = $cow
                    ? implode(' · ', array_filter([$cow->current_status, $cow->isExited() ? null : $cow->health_status]))
                    : 'Sapi tidak ditemukan. Periksa NIK ternak dan tanda bacanya.';
            }

            return response()->view('landing', compact('landing', 'totalCows', 'totalCalves', 'totalIb', 'status'))
                ->header('Cache-Control', 'private, no-store');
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

    public function showLogin(Request $request)
    {
        if (Auth::check() && !Auth::user()->isGuest()) {
            return redirect()->route('dashboard');
        }

        $demoAccounts = [];
        $demoPassword = null;
        if (config('app.show_demo_accounts')) {
            $demoPassword = $this->localDemoPassword($request);
            $demoAccounts = $this->demoAccounts($demoPassword);
        }

        return response()
            ->view('auth.login', compact('demoAccounts', 'demoPassword'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    private function localDemoPassword(Request $request): ?string
    {
        $password = config('app.demo_account_password');
        if (!config('app.show_demo_accounts') || !app()->environment('local')
            || !in_array($request->getClientIp(), ['127.0.0.1', '::1'], true)
            || !is_string($password) || $password === '' || $password === 'password') {
            return null;
        }

        return $password;
    }

    private function demoAccounts(?string $password): array
    {
        $emailsByPortal = [
            'admin_provinsi' => ['admin@siternak.go.id'],
            'admin_kabupaten' => ['admin.gorontalo@siternak.go.id', 'admin.kotagorontalo@siternak.go.id', 'admin.boalemo@siternak.go.id'],
            'inseminator' => ['operator@siternak.go.id', 'operator2@siternak.go.id', 'hasman@siternak.go.id', 'yudi@siternak.go.id'],
        ];

        if ($password !== null) {
            $emailsByPortal = array_map(fn (string $email) => [$email], self::LOCAL_DEMO_EMAILS);
        }

        $accounts = User::query()->with('roles')
            ->where('is_active', true)
            ->whereIn('email', array_merge(...array_values($emailsByPortal)))
            ->get()->keyBy('email');

        $accountsByPortal = [];
        foreach ($emailsByPortal as $portal => $emails) {
            foreach ($emails as $email) {
                $account = $accounts->get($email);
                if ($account && $this->loginPortal($account) === $portal
                    && ($password === null || Hash::check($password, $account->password))) {
                    $accountsByPortal[$portal][] = $account;
                }
            }
        }

        return $accountsByPortal;
    }

    private function loginPortal(User $user): ?string
    {
        return match (true) {
            $user->isAdminProvinsi(), $user->hasAnyRole(['kabid', 'kepala_dinas']) => 'admin_provinsi',
            $user->isAdminKabupaten() => 'admin_kabupaten',
            $user->isOperator() => 'inseminator',
            default => null,
        };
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

        if ($credentials['password'] === 'password'
            || (in_array(strtolower($credentials['email']), self::LOCAL_DEMO_EMAILS, true)
                && $this->localDemoPassword($request) === null)) {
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
            $actualRoleKey = $this->loginPortal($candidate);

            if ($actualRoleKey !== $loginRole && !($loginRole === 'inseminator' && $candidate->isOperator())) {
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
