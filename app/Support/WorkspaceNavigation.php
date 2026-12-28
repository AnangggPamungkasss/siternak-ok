<?php

namespace App\Support;

use App\Models\User;

final class WorkspaceNavigation
{
    public static function forUser(?User $user): array
    {
        $links = [
            'Halaman utama' => 'home', 'Akun saya' => 'account.edit', 'Input IB baru' => 'cows.create',
            'Konfirmasi' => 'confirmations.index', 'Data sapi' => 'cows.index',
            'Kebuntingan' => 'pregnancies.index', 'Pedet' => 'calves.index',
            'Peternak' => 'farmers.index',
            'Laporan' => 'reports.index', 'Kinerja petugas' => 'reports.inseminators',
        ];
        if ($user?->isAdminProvinsi()) {
            if ($user->can('manage-straws')) {
                $links['Audit Stok'] = 'straws.audits';
            }
            $links['Rapat'] = 'rapat.index';
            if ($user->can('manage-regions')) {
                $links['Wilayah'] = 'regions.index';
            }
            if ($user->can('manage-users')) {
                $links['Pengguna'] = 'users.index';
            }
            $links['Pengaturan halaman depan'] = 'settings.landing.edit';
        }

        $staff = $user?->canOperate() ?? false;
        if ($staff) {
            $links['Master Straw'] = 'straws.index';
            $links['Distribusi Stok'] = 'straws.distribution';
        } else {
            unset($links['Input IB baru'], $links['Konfirmasi']);
            if (! $user) {
                unset($links['Akun saya']);
            }
            if (! $user || ! $user->hasAnyRole(['kabid', 'kepala_dinas'])) {
                $links['Masuk akun'] = 'login';
            }
        }
        if ($user?->hasAnyRole(['admin_provinsi', 'admin_kabupaten_kota', 'kabid', 'kepala_dinas'])) {
            $links['Usulan distribusi'] = 'straws.proposals';
        }
        $links = array_map(fn ($route) => route($route), $links);
        if ($staff) {
            $links['Dashboard klasik'] = route('dashboard', ['classic' => 1]);
        }

        return [
            'name' => $user?->name ?? 'Pengunjung',
            'role' => $user?->getRoleBadgeText() ?? 'Akses publik',
            'admin' => $user?->isAdmin() ?? false,
            'operator' => $user?->isOperator() ?? false,
            'staff' => $staff,
            'links' => $links,
            'dashboard' => route('dashboard'),
            'logout' => $user ? route('logout') : null,
            'sync' => $staff ? route('pregnancy.trigger-cron') : null,
        ];
    }
}
