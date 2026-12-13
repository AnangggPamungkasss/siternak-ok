@extends('layouts.app')

@section('title', 'Leaderboard Inseminator')

@section('content')
<div class="stack">

    <div class="page-header">
        <div>
            <h1 class="page-header-title">
                <i class="fa-solid fa-trophy text-warning" aria-hidden="true"></i>
                <span>Leaderboard Kinerja Inseminator</span>
            </h1>
            <p class="page-header-sub">Peringkat utama berdasarkan CR tertinggi. Jika CR seri: pelayanan IB terbanyak, CvR tertinggi, lalu wilayah A–Z dan nama inseminator A–Z.</p>
        </div>

        <div class="page-header-actions">
            <a href="{{ route('reports.inseminators.excel', request()->query()) }}" class="btn btn-primary">
                <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
            <a href="{{ route('reports.inseminators.pdf', request()->query()) }}" target="_blank" rel="noopener noreferrer" class="btn btn-danger">
                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                <span>Cetak PDF</span>
            </a>
            <a href="{{ route('reports.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-file-invoice text-primary" aria-hidden="true"></i>
                <span>Rekap Laporan</span>
            </a>
        </div>
    </div>

    <div class="grid-4 tabular-nums">
        <div class="stat-card">
            <div>
                <span class="stat-label">Total Inseminator</span>
                <div class="stat-value text-warning">{{ count($inseminatorRecap) }} <span class="text-xs text-muted">Petugas</span></div>
            </div>
            <div class="stat-icon" style="color: var(--warning);"><i class="fa-solid fa-user-doctor" aria-hidden="true"></i></div>
        </div>

        <div class="stat-card is-highlight">
            <div>
                <span class="stat-label text-primary">Total Pelayanan IB</span>
                <div class="stat-value text-primary">{{ number_format($totalIbAll) }} <span class="text-xs text-muted">Ternak</span></div>
            </div>
            <div class="stat-icon"><i class="fa-solid fa-syringe" aria-hidden="true"></i></div>
        </div>

        <div class="stat-card">
            <div>
                <span class="stat-label text-info">Sapi Bunting Positif</span>
                <div class="stat-value text-info">{{ number_format($totalBuntingAll) }} <span class="text-xs text-muted">Ekor</span></div>
            </div>
            <div class="stat-icon" style="color: var(--info);"><i class="fa-solid fa-notes-medical" aria-hidden="true"></i></div>
        </div>

        <div class="stat-card">
            <div>
                <span class="stat-label text-teal">Rata-rata CR %</span>
                <div class="stat-value text-teal">{{ number_format($avgCr, 2, ',', '.') }}%</div>
            </div>
            <div class="stat-icon" style="color: var(--teal);"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></div>
        </div>
    </div>

    <div class="card card-pad">
        <form data-workspace-filters method="GET" action="{{ route('reports.inseminators') }}" class="form-grid-4">
            <div>
                <label for="ins-regency" class="form-label">Kabupaten / Kota</label>
                <select id="ins-regency" name="regency_id" class="form-select">
                    <option value="">-- Semua Kab/Kota --</option>
                    @foreach($regencies as $reg)
                        <option value="{{ $reg->id }}" {{ request('regency_id') == $reg->id ? 'selected' : '' }}>{{ $reg->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="ins-start" class="form-label">Periode Dari</label>
                <input id="ins-start" type="date" name="start_date" value="{{ $startDate ?? '' }}" class="form-control tabular-nums">
            </div>

            <div>
                <label for="ins-end" class="form-label">Sampai Tanggal</label>
                <input id="ins-end" type="date" name="end_date" value="{{ $endDate ?? '' }}" class="form-control tabular-nums">
            </div>

            <div class="flex-row" style="align-items: flex-end;">
                <button type="submit" class="btn btn-primary flex-1">Filter Kinerja</button>
                <a href="{{ route('reports.inseminators') }}" class="btn btn-secondary" title="Reset">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- D4: Rekap Jumlah Inseminator Berjenjang per Kabupaten/Kota (Klik kabupaten untuk melihat daftar petugas berkode 01, 02, dst.) --}}
    @if(!empty($regencySummary) && $regencySummary->count() > 0 && (!auth()->check() || !auth()->user()->isAdminKabupaten()))
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fa-solid fa-map-location-dot text-primary" aria-hidden="true"></i>
                <span>Rekap Inseminator per Kabupaten / Kota</span>
            </h2>
            @if(!empty($regencyId))
                <a href="{{ route('reports.inseminators', array_filter(['start_date' => $startDate, 'end_date' => $endDate])) }}" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Semua Kabupaten/Kota
                </a>
            @else
                <span class="text-xs text-muted">Klik salah satu Kabupaten/Kota untuk melihat daftar petugas wilayah tersebut</span>
            @endif
        </div>
        <div class="table-wrap">
            <table class="data-table tabular-nums">
                <thead>
                    <tr>
                        <th>Kabupaten / Kota</th>
                        <th class="text-center">Jumlah Inseminator</th>
                        <th class="text-center">Total Pelayanan IB</th>
                        <th class="text-center">Sapi Bunting</th>
                        <th class="text-center">Pedet Lahir</th>
                        <th class="text-center">Rata-rata CR %</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($regencySummary as $regRow)
                        <tr style="{{ (string) $regencyId === (string) $regRow->regency_id ? 'background: var(--primary-soft);' : '' }}">
                            <td class="fw-bold">
                                @if($regRow->regency_id)
                                    <a href="{{ route('reports.inseminators', array_filter(['regency_id' => $regRow->regency_id, 'start_date' => $startDate, 'end_date' => $endDate])) }}" class="text-primary">
                                        {{ $regRow->regency_name }} &rarr;
                                    </a>
                                @else
                                    {{ $regRow->regency_name }}
                                @endif
                            </td>
                            <td class="text-center fw-bold">{{ number_format($regRow->inseminator_count) }} Petugas</td>
                            <td class="text-center fw-bold text-info">{{ number_format($regRow->total_ib) }}</td>
                            <td class="text-center fw-bold text-primary">{{ number_format($regRow->total_bunting) }}</td>
                            <td class="text-center fw-bold text-teal">{{ number_format($regRow->total_melahirkan) }}</td>
                            <td class="text-center"><span class="badge badge-success">{{ number_format($regRow->avg_cr, 2, ',', '.') }}%</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fa-solid fa-trophy text-warning" aria-hidden="true"></i>
                <span>Peringkat Kinerja Inseminator (CR Tertinggi)</span>
            </h2>
        </div>

        <div class="mobile-list">
            @forelse($inseminatorRecap as $index => $row)
            <div class="mobile-row stack-sm tabular-nums">
                <div class="flex-between">
                    <div class="flex-row min-w-0">
                        <span class="rank-badge {{ $index === 0 ? 'rank-1' : ($index === 1 ? 'rank-2' : ($index === 2 ? 'rank-3' : '')) }}" style="{{ $index > 2 ? 'background:var(--bg-muted); color:var(--text-muted);' : '' }}">
                            #{{ $index + 1 }}
                        </span>
                        <span class="fw-bold">{{ $row->officer_name }}</span>
                    </div>
                    <span class="badge {{ $row->cr >= 60 ? 'badge-success' : ($row->cr >= 40 ? 'badge-warning' : 'badge-danger') }}">
                        CR {{ number_format($row->cr, 2, ',', '.') }}%
                    </span>
                </div>
                <div class="text-xs text-muted">{{ $row->regency_name ?: 'Wilayah tidak diketahui' }} · {{ $row->performance_label }}</div>
                <div class="grid-3 sub-box text-center text-xs">
                    <div>
                        <span class="text-muted" style="display:block;">Pelayanan IB</span>
                        <strong class="text-info">{{ number_format($row->total_ib) }}</strong>
                    </div>
                    <div>
                        <span class="text-muted" style="display:block;">Sapi Bunting</span>
                        <strong class="text-primary">{{ number_format($row->total_bunting) }}</strong>
                    </div>
                    <div>
                        <span class="text-muted" style="display:block;">Pedet Lahir</span>
                        <strong class="text-teal">{{ number_format($row->total_melahirkan) }}</strong>
                    </div>
                </div>
            </div>
            @empty
            <div class="card-pad text-center text-xs text-muted">Belum ada data inseminator yang sesuai dengan pencarian.</div>
            @endforelse
        </div>

        <div class="desktop-table table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 72px;">Peringkat</th>
                        <th>Nama Inseminator / Petugas</th>
                        <th>Kabupaten / Kota</th>
                        <th class="text-center">Total Pelayanan IB</th>
                        <th class="text-center">Sapi Bunting Positif</th>
                        <th class="text-center">Pedet Lahir Selesai</th>
                        <th class="text-center">Conception Rate (CR %)</th>
                        <th class="text-center">Status Kinerja</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inseminatorRecap as $index => $row)
                    @php $orderCode = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT); @endphp
                    <tr class="tabular-nums">
                        <td class="text-center fw-bold">
                            @if($index < 3)
                                <span class="rank-badge rank-{{ $index + 1 }}">{{ $orderCode }}</span>
                            @else
                                <span class="text-muted">{{ $orderCode }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex-row">
                                <span class="badge badge-success font-mono">{{ $orderCode }}</span>
                                <div>
                                    <div class="fw-bold">{{ $row->officer_name }}</div>
                                    <div class="text-xs text-muted">{{ $row->regency_name ?: 'Wilayah tidak diketahui' }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $row->regency_name ?: 'Wilayah tidak diketahui' }}</td>
                        <td class="text-center fw-bold text-info" style="font-size: 14px;">{{ number_format($row->total_ib) }}</td>
                        <td class="text-center fw-bold text-primary" style="font-size: 14px;">{{ number_format($row->total_bunting) }}</td>
                        <td class="text-center fw-bold text-teal" style="font-size: 14px;">{{ number_format($row->total_melahirkan) }}</td>
                        <td class="text-center">
                            <span class="badge {{ $row->cr >= 60 ? 'badge-success' : ($row->cr >= 40 ? 'badge-warning' : 'badge-danger') }}">{{ number_format($row->cr, 2, ',', '.') }}%</span>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $row->cr >= 60 ? 'badge-success' : ($row->cr >= 40 ? 'badge-warning' : 'badge-danger') }}">{{ $row->performance_label }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding: 28px;">Belum ada data inseminator yang sesuai dengan pencarian.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
