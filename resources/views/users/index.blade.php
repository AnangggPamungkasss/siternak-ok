@extends('layouts.app')

@section('title', 'Manajemen Pengguna & Scope Regional')

@section('content')
@php
    $roleLabels = array_column($roleOptions, 'label', 'value');
@endphp
<div class="stack"
     x-data="{
        openAddUserModal: false,
        openEditUserModal: false,
        editUserData: { id: '', name: '', email: '', regency_id: '', phone: '' }
     }"
     @keydown.escape.window="openAddUserModal = false; openEditUserModal = false">

    @if($errors->any())
        <div role="alert" class="alert alert-danger">
            <div class="alert-body">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-user-gear text-primary" aria-hidden="true"></i>
                <span>Kelola Akun Pengguna</span>
            </h1>
            <p class="page-header-sub">
                Pengaturan akun resmi: <strong>Admin Provinsi</strong> (seluruh Gorontalo, wilayah &amp; master straw), <strong>Admin Kabupaten/Kota (Recorder Dinas)</strong> (otomatis terfilter per kabupaten), dan <strong>Inseminator</strong> (input lapangan mobile lintas kabupaten).
            </p>
            @if(auth()->user() && auth()->user()->isAdminKabupaten())
                <span class="badge badge-warning" style="margin-top: 8px;">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    Scope Regional Terkunci: {{ auth()->user()->regency->name ?? 'Kabupaten/Kota Anda' }}
                </span>
            @endif
        </div>

        <div class="page-header-actions">
            @can('manage-users')
            <button type="button" @click="openAddUserModal = true" class="btn btn-primary">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Tambah User / Admin Baru</span>
            </button>
            @endcan
        </div>
    </div>

    <div class="card card-pad">
        <form data-workspace-filters method="GET" action="{{ route('users.index') }}" class="form-grid">
            <input class="form-control" name="search" type="search" value="{{ $search }}" maxlength="150" placeholder="Cari nama atau email…">
            <select class="form-select" name="role" aria-label="Peran pengguna">
                <option value="">Semua peran</option>
                @foreach($roleOptions as $option)
                    <option value="{{ $option['value'] }}" @selected(request('role') === $option['value'])>{{ $option['label'] }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">Terapkan filter</button>
        </form>
    </div>
    <div class="card">
        {{-- Tampilan Mobile --}}
        <div class="mobile-list">
            @forelse($users as $u)
                @php
                    $roleBadges = [
                        'admin_provinsi' => 'badge-success',
                        'admin_kabupaten_kota' => 'badge-info',
                        'inseminator' => 'badge-warning',
                        'guest' => 'badge-neutral',
                    ];
                @endphp
                <div class="mobile-row stack-sm">
                    <div class="mobile-row-top">
                        <div class="mobile-row-left">
                            @if($u->id !== auth()->id())
                                <div class="action-menu" data-action-menu>
                                    <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Aksi user {{ $u->name }}">
                                        <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                    </button>
                                    <div class="action-popover" role="menu">
                                        @can('manage-users')
                                        <button type="button" class="action-item action-item-warning" role="menuitem"
                                            @click="editUserData = @js($u->only(['id', 'name', 'email', 'regency_id', 'phone'])); window.dispatchEvent(new CustomEvent('user-role-picker:set', { detail: { pickerId: 'edit-user-roles', roles: @js($u->getRoleNames()->values()->all()) } })); openEditUserModal = true">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit User
                                        </button>
                                        <div class="action-divider"></div>
                                        <form action="{{ route('users.toggle-status', $u->id) }}" method="POST" onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="action-item {{ $u->is_active ? 'action-item-danger' : 'action-item-warning' }}" role="menuitem">
                                                <i class="fa-solid {{ $u->is_active ? 'fa-user-slash' : 'fa-user-check' }}" aria-hidden="true"></i> {{ $u->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="fw-bold">{{ $u->name }}</div>
                                <div class="text-xs text-muted font-mono">{{ $u->email }}</div>
                                <div class="text-xs text-muted" style="margin-top: 3px;">
                                    @if($u->isAdminProvinsi())
                                        <span class="text-primary fw-600"><i class="fa-solid fa-layer-group"></i> Provinsi Gorontalo</span>
                                    @elseif($u->regency)
                                        <span class="text-teal fw-600"><i class="fa-solid fa-location-dot"></i> {{ $u->regency->name }}</span>
                                    @else
                                        <span>Semua Wilayah</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="stack-xs">
                            <div class="flex-row flex-wrap">
                                @forelse($u->roles as $role)
                                    <span class="badge {{ $roleBadges[$role->name] ?? 'badge-neutral' }}">{{ $roleLabels[$role->name] ?? $role->name }}</span>
                                @empty
                                    <span class="badge badge-neutral">Belum ada role</span>
                                @endforelse
                            </div>
                            <span class="badge {{ $u->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $u->is_active ? 'AKTIF' : 'NONAKTIF' }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card-pad text-center text-muted text-xs">Tidak ada user ditemukan pada scope ini.</div>
            @endforelse
        </div>

        {{-- Tabel Desktop (Kolom Aksi di Kiri dengan Titik 3) --}}
        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-action">Aksi</th>
                        <th>Nama Pengguna</th>
                        <th>Email Login</th>
                        <th>Scope Wilayah</th>
                        <th>Role Hak Akses</th>
                        <th>Status Akun</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                    @php
                        $roleBadges = [
                            'admin_provinsi' => 'badge-success',
                            'admin_kabupaten_kota' => 'badge-info',
                            'inseminator' => 'badge-warning',
                            'guest' => 'badge-neutral',
                        ];
                    @endphp
                    <tr>
                        <td class="col-action">
                            @if($u->id !== auth()->id())
                                <div class="action-menu" data-action-menu>
                                    <button type="button" class="action-trigger" aria-haspopup="true" aria-expanded="false" aria-label="Menu aksi {{ $u->name }}">
                                        <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                    </button>
                                    <div class="action-popover" role="menu">
                                        @can('manage-users')
                                        <button type="button" class="action-item action-item-warning" role="menuitem"
                                            @click="editUserData = @js($u->only(['id', 'name', 'email', 'regency_id', 'phone'])); window.dispatchEvent(new CustomEvent('user-role-picker:set', { detail: { pickerId: 'edit-user-roles', roles: @js($u->getRoleNames()->values()->all()) } })); openEditUserModal = true">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit User
                                        </button>
                                        <div class="action-divider"></div>
                                        <form action="{{ route('users.toggle-status', $u->id) }}" method="POST" onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="action-item {{ $u->is_active ? 'action-item-danger' : 'action-item-warning' }}" role="menuitem">
                                                <i class="fa-solid {{ $u->is_active ? 'fa-user-slash' : 'fa-user-check' }}" aria-hidden="true"></i> {{ $u->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </div>
                            @else
                                <span class="text-xs text-muted" title="Akun Anda">-</span>
                            @endif
                        </td>
                        <td class="nowrap">
                            <div class="flex-row">
                                <div class="sidebar-avatar" style="width: 30px; height: 30px; font-size: 12px;">
                                    {{ strtoupper(substr($u->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="fw-bold">{{ $u->name }}</div>
                                    <div class="text-xs text-muted font-mono tabular-nums">{{ $u->phone ?? 'Tidak ada no hp' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="font-mono fw-600 nowrap">{{ $u->email }}</td>
                        <td class="nowrap">
                            @if($u->isAdminProvinsi())
                                <span class="badge badge-success">
                                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i> Provinsi (Seluruh Kab/Kota)
                                </span>
                            @elseif($u->regency)
                                <span class="badge badge-teal">
                                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $u->regency->name }}
                                </span>
                            @else
                                <span class="text-muted text-xs">Semua Wilayah</span>
                            @endif
                        </td>
                        <td class="nowrap">
                            <div class="flex-row flex-wrap">
                                @forelse($u->roles as $role)
                                    <span class="badge {{ $roleBadges[$role->name] ?? 'badge-neutral' }}">{{ $roleLabels[$role->name] ?? $role->name }}</span>
                                @empty
                                    <span class="badge badge-neutral">Belum ada role</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="nowrap"><span class="badge {{ $u->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $u->is_active ? 'AKTIF' : 'NONAKTIF' }}</span></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 28px;">Tidak ada user ditemukan pada scope ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $users->links() }}
    {{-- Modal Tambah User --}}
    @can('manage-users')
    <div x-show="openAddUserModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openAddUserModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Pengguna Baru</h2>
                <button @click="openAddUserModal = false" type="button" aria-label="Tutup modal tambah pengguna" class="modal-close">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="modal-body stack-sm">
                    <div>
                        <label for="add-user-name" class="form-label">Nama Lengkap <span class="req">*</span></label>
                        <input id="add-user-name" type="text" name="name" required placeholder="Contoh: Admin Kab. Gorontalo / Budi Inseminator" class="form-control">
                    </div>
                    <div>
                        <label for="add-user-email" class="form-label">Email Login <span class="req">*</span></label>
                        <input id="add-user-email" type="email" name="email" required placeholder="admin.gorontalo@siternak.go.id" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Pilih Role Hak Akses <span class="req">*</span></label>
                        <div
                            data-user-role-picker
                            data-picker-id="add-user-roles"
                            data-input-name="roles[]"
                            data-initial-roles="{{ json_encode(['inseminator']) }}"
                            data-role-options="{{ json_encode($roleOptions, JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                        ></div>
                        <p class="form-hint">Pilih satu atau beberapa role. Cakupan kabupaten/kota tetap satu lokasi.</p>
                    </div>
                    <div>
                        <label for="add-user-regency" class="form-label">Wilayah Kabupaten/Kota</label>
                        <select id="add-user-regency" name="regency_id" class="form-select" {{ auth()->user() && auth()->user()->isAdminKabupaten() ? 'disabled' : '' }}>
                            @if(!auth()->user() || !auth()->user()->isAdminKabupaten())
                            <option value="">-- Semua Kabupaten (Admin Provinsi) --</option>
                            @endif
                            @foreach($regencies as $reg)
                            <option value="{{ $reg->id }}" {{ (auth()->user() && auth()->user()->regency_id == $reg->id) ? 'selected' : '' }}>{{ $reg->name }}</option>
                            @endforeach
                        </select>
                        <p class="form-hint">
                            @if(auth()->user() && auth()->user()->isAdminKabupaten())
                                Terkunci pada wilayah Kabupaten/Kota Anda.
                            @else
                                Kosongkan jika akun adalah Admin Provinsi yang memiliki akses seluruh Gorontalo.
                            @endif
                        </p>
                    </div>
                    <div>
                        <label for="add-user-password" class="form-label">Kata Sandi (Password) <span class="req">*</span></label>
                        <input id="add-user-password" type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter" class="form-control">
                    </div>
                    <div>
                        <label for="add-user-phone" class="form-label">No. Telepon / WhatsApp</label>
                        <input id="add-user-phone" type="text" name="phone" placeholder="081234567890" class="form-control tabular-nums">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openAddUserModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan User</button>
                </div>
            </form>
        </div>
    </div>
    @endcan

    @can('manage-users')
    {{-- Modal Edit User --}}
    <div x-show="openEditUserModal" x-cloak class="modal-overlay" role="dialog" aria-modal="true">
        <div @click.away="openEditUserModal = false" class="modal-box">
            <div class="modal-header">
                <h2 class="modal-title">Edit Data Pengguna</h2>
                <button @click="openEditUserModal = false" type="button" aria-label="Tutup modal edit pengguna" class="modal-close">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="'/users/' + editUserData.id" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body stack-sm">
                    <div>
                        <label for="edit-user-name" class="form-label">Nama Lengkap <span class="req">*</span></label>
                        <input id="edit-user-name" type="text" name="name" x-model="editUserData.name" required class="form-control">
                    </div>
                    <div>
                        <label for="edit-user-email" class="form-label">Email Login <span class="req">*</span></label>
                        <input id="edit-user-email" type="email" name="email" x-model="editUserData.email" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Pilih Role Hak Akses <span class="req">*</span></label>
                        <div
                            data-user-role-picker
                            data-picker-id="edit-user-roles"
                            data-input-name="roles[]"
                            data-initial-roles="[]"
                            data-role-options="{{ json_encode($roleOptions, JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                        ></div>
                        <p class="form-hint">Pilih satu atau beberapa role. Cakupan kabupaten/kota tetap satu lokasi.</p>
                    </div>
                    <div>
                        <label for="edit-user-regency" class="form-label">Wilayah Kabupaten/Kota</label>
                        <select id="edit-user-regency" name="regency_id" x-model="editUserData.regency_id" class="form-select" {{ auth()->user() && auth()->user()->isAdminKabupaten() ? 'disabled' : '' }}>
                            @if(!auth()->user() || !auth()->user()->isAdminKabupaten())
                            <option value="">-- Semua Kabupaten (Admin Provinsi) --</option>
                            @endif
                            @foreach($regencies as $reg)
                            <option value="{{ $reg->id }}">{{ $reg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit-user-password" class="form-label">Kata Sandi Baru (Kosongkan jika tidak diubah)</label>
                        <input id="edit-user-password" type="password" name="password" placeholder="Biarkan kosong jika tidak diubah" class="form-control">
                    </div>
                    <div>
                        <label for="edit-user-phone" class="form-label">No. Telepon / WhatsApp</label>
                        <input id="edit-user-phone" type="text" name="phone" x-model="editUserData.phone" placeholder="081234567890" class="form-control tabular-nums">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" @click="openEditUserModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    @endcan

</div>
@endsection
