@php
    $data['links'] = [
        'master' => route('straws.index'),
        'distribution' => route('straws.distribution'),
        'non_ib' => route('straws.non-ib.index'),
    ];
    if (auth()->user()->isAdminProvinsi() && auth()->user()->can('manage-straws')) {
        $data['links']['audit'] = route('straws.audits');
    }
    $data['old'] = \Illuminate\Support\Arr::only(request()->session()->getOldInput(), [
        'intent', 'item_id', 'breed', 'kode_bull', 'kode_batch', 'bull_name', 'producer', 'stock',
        'notes', 'quantity', 'reason', 'stock_to_add', 'stock_item', 'regency_id', 'operator_id',
    ]);
    $data['errors'] = collect($errors->getBags())->flatMap(fn ($bag) => $bag->all())->values();
@endphp
<div id="straw-workspace" x-ignore data-props="{{ json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}">
    <p role="status">Memuat stok straw…</p>
</div>
@if(isset($pager) && $pager->hasPages())
    <div class="card">{{ $pager->links() }}</div>
@endif
