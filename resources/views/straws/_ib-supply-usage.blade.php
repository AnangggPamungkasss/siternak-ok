@if(isset($ibSupplyItems) && $ibSupplyItems->isNotEmpty())
    <div class="form-section stack-sm">
        <div>
            <h3 class="text-xs fw-bold">Pemakaian barang non-IB pada pelayanan ini</h3>
            <p class="form-hint">Isi jumlah plastik sheet, glove, atau barang lain yang dipakai. Stok inseminator akan berkurang sesuai jumlah yang dicatat.</p>
        </div>
        <div class="grid-2">
            @foreach($ibSupplyItems as $item)
                <label>
                    <span class="form-label">{{ $item->name }} dipakai ({{ $item->unit }})</span>
                    <input class="form-control" type="number" name="supply_usage[{{ $item->id }}]"
                           min="0" max="1000000" step="0.001"
                           value="{{ old('supply_usage.'.$item->id, '0') }}">
                </label>
            @endforeach
        </div>
    </div>
@endif
