@extends('layouts.app')

@section('title', 'Audit stok straw')

@section('content')
<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-header-title">Audit stok straw</h1>
            <p class="page-header-sub">{{ $batch ? 'Riwayat satu batch' : 'Semua batch' }} · Waktu Indonesia Tengah (WITA)</p>
        </div>
        <div class="page-header-actions">
            @if($batch)
                <a class="btn btn-secondary" href="{{ route('straws.audits') }}">Semua batch</a>
            @endif
            <a class="btn btn-secondary" href="{{ route('straws.index') }}">Kembali ke Straw</a>
        </div>
    </div>
    @forelse($audits as $audit)
        <article class="card card-pad stack-sm">
            <div class="flex-between flex-wrap">
                <h2 class="card-title">{{ $audit->action }}</h2>
                <time datetime="{{ $audit->created_at->toIso8601String() }}">
                    {{ $audit->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i:s') }} WITA
                </time>
            </div>
            <div>{{ $audit->user_name }} · ID pengguna {{ $audit->user_id }}</div>
            <div class="text-sm text-muted">{{ $audit->straw_label }}</div>
            @if($audit->damage_photo)
                <div>
                    <strong>{{ $audit->field_changes['stock']['before'] - $audit->field_changes['stock']['after'] }} unit rusak</strong>
                    <p>{{ $audit->damage_reason }}</p>
                    <a class="btn btn-secondary btn-sm" href="{{ route('straws.photo', $audit) }}" target="_blank" rel="noopener">Lihat foto kerusakan</a>
                </div>
            @endif
            <div style="overflow-x: auto">
                <table class="data-table">
                    <thead><tr><th>Data</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
                    <tbody>
                        @foreach($audit->field_changes as $field => $values)
                            <tr>
                                <td>{{ \App\Models\BullStrawAudit::FIELDS[$field] ?? $field }}</td>
                                @foreach(['before', 'after'] as $key)
                                    <td style="overflow-wrap: anywhere">
                                        @if($field === 'is_active' && $values[$key] !== null)
                                            {{ $values[$key] ? 'Ya' : 'Tidak' }}
                                        @else
                                            {{ $values[$key] ?? '—' }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    @empty
        <p class="card card-pad">Belum ada perubahan yang tercatat sejak audit diaktifkan.</p>
    @endforelse
    @if($audits->hasPages())
        <div class="card">{{ $audits->links() }}</div>
    @endif
</div>
@endsection
