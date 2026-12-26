@extends('layouts.app')
@section('title', 'Audit stok straw')
@section('content')
@php
    $data = [
        'page' => 'audit',
        'batch' => $batch,
        'rows' => $audits->getCollection()->map(function ($audit) {
            $changes = $audit->field_changes;
            return [
                'id' => $audit->id,
                'action' => $audit->action,
                'when' => $audit->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                'actor' => $audit->user_name.' · ID '.$audit->user_id,
                'label' => $audit->straw_label,
                'damage' => $audit->damage_photo ? ($changes['stock']['before'] - $changes['stock']['after']).' unit rusak' : null,
                'reason' => $audit->damage_reason,
                'photo' => $audit->damage_photo ? route('straws.photo', $audit) : null,
                'changes' => collect($changes)->mapWithKeys(fn ($value, $key) => [\App\Models\BullStrawAudit::FIELDS[$key] ?? $key => $value]),
            ];
        }),
    ];
@endphp
@include('straws.panel', ['pager' => $audits])
@endsection
