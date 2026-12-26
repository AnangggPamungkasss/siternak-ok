@extends('layouts.app')
@section('title', 'Master straw')
@section('content')
@php
    $manage = auth()->user()->isAdminProvinsi() && auth()->user()->can('manage-straws');
    $data = [
        'page' => 'master',
        'search' => $search,
        'groups' => $breedStocks,
        'scope_label' => $scopeLabel,
        'detail_url' => route('straws.details'),
    ];
    if ($manage) {
        $data['create'] = route('straws.store');
        $data['breeds'] = array_values(\App\Services\InseminatorStock::strawBreeds($breeds));
        $data['restockLabel'] = 'Tambah Stok';
        $data['finalLabel'] = 'Stok akhir (dosis)';
    }
@endphp
@include('straws.panel')
@endsection
