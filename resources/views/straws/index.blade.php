@extends('layouts.app')
@section('title', 'Master straw')
@section('content')
@php
    $manage = auth()->user()->isAdminProvinsi() && auth()->user()->can('manage-straws');
    $data = [
        'page' => 'master',
        'search' => $search,
        'totals' => $breedStocks,
        'rows' => $straws->getCollection()->map(function ($item) use ($manage) {
            $row = $item->only(['id', 'breed', 'kode_batch', 'bull_name', 'producer', 'stock', 'is_active']);
            $row['kode_bull'] = $item->effective_kode_bull;
            if ($manage) {
                $row['notes'] = $item->notes;
                $row['edit'] = route('straws.update', $item);
                $row['restock'] = route('straws.restock', $item);
                $row['damage'] = route('straws.damage', $item);
                $row['history'] = route('straws.audits', ['batch' => $item->id]);
            }
            return $row;
        }),
    ];
    if ($manage) {
        $data['create'] = route('straws.store');
        $data['breeds'] = array_values(\App\Services\InseminatorStock::strawBreeds($breeds));
        $data['restockLabel'] = 'Tambah Stok';
        $data['finalLabel'] = 'Stok akhir (dosis)';
    }
@endphp
@include('straws.panel', ['pager' => $straws])
@endsection
