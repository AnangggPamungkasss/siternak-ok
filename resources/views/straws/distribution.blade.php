@extends('layouts.app')
@section('title', 'Distribusi straw')
@section('content')
@php
    $operator = auth()->user();
    if ($operator->isOperator()) {
        foreach ($balances as $balance) {
            if ($balance->owner_key === 'user:'.$operator->id && $balance->quantity > 0) {
                $balance->damage = route('straws.damage', $balance->id);
            }
        }
    }
    $data = [
        'page' => 'distribution',
        'search' => $search,
        'rows' => $balances->values(),
        'history' => $movements->getCollection()->map(fn ($movement) => [
            'id' => $movement->id,
            'when' => $movement->created_at?->timezone('Asia/Makassar')->format('d/m/Y H:i').' WITA',
            'type' => $movement->movement_type,
            'from' => $movement->from_label ?: 'Saldo awal',
            'to' => $movement->to_label ?: 'Keluar stok',
            'name' => $movement->performer?->name ?: 'Impor data',
            'breed' => $movement->breed,
            'batch' => $movement->bull_straw_label,
            'quantity' => $movement->quantity,
            'notes' => $movement->notes,
            'photo' => $movement->damage_photo ? route('straws.damage-photo', $movement) : null,
        ]),
    ];
    if ($canTransferToRegency || $canTransferToInseminator) {
        $data['transfer'] = [
            'url' => route($canTransferToRegency ? 'straws.distribution.regency' : 'straws.distribution.inseminator'),
            'title' => $canTransferToRegency ? 'Salurkan stok provinsi ke kabupaten/kota' : 'Salurkan stok kabupaten/kota ke inseminator',
            'field' => $canTransferToRegency ? 'regency_id' : 'operator_id',
            'destinations' => ($canTransferToRegency ? $regencies : $operators)->map->only(['id', 'name']),
            'options' => $transferOptions->values(),
        ];
    }
@endphp
@include('straws.panel', ['pager' => $movements])
@endsection
