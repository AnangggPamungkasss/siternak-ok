<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\BullStraw;
use App\Models\Cow;
use App\Models\PregnancyRecord;

/**
 * Controller Master Data Identitas Pejantan (Straw) IB
 * Dikelola oleh Admin Provinsi (distribusi dari provinsi) dengan 3 kolom utama:
 * Rumpun (breed), Kode Bull (kode_bull), dan Kode Batch (kode_batch), plus Produsen (opsional).
 */
class BullStrawController extends Controller
{
    private const MAX_STOCK = 4_294_967_295;

    public function index(Request $request)
    {
        $filters = $request->validate(['search' => 'nullable|string|max:100']);
        $search = $filters['search'] ?? '';
        $query = BullStraw::query();
        if ($search !== '') {
            $query->where(function ($matching) use ($search) {
                $matching->where('code', 'LIKE', "%{$search}%")
                    ->orWhere('kode_bull', 'LIKE', "%{$search}%")
                    ->orWhere('kode_batch', 'LIKE', "%{$search}%")
                    ->orWhere('breed', 'LIKE', "%{$search}%");
            });
        }

        $breedStocks = (clone $query)
            ->selectRaw('breed, SUM(CASE WHEN is_active THEN stock ELSE 0 END) as total_stock')
            ->groupBy('breed')->orderBy('breed')->get();
        $straws = $query->orderBy('breed')->orderBy('kode_bull')->orderBy('kode_batch')->orderBy('id')
            ->paginate(12)->withQueryString();
        $breeds = Cow::BREEDS;

        return view('straws.index', compact('straws', 'breedStocks', 'breeds', 'search'));
    }

    public function store(Request $request)
    {
        if (!auth()->check() || !auth()->user()->isAdminProvinsi()) {
            return back()->with('error', 'Master data straw pejantan hanya dapat dikelola oleh Admin Provinsi.');
        }

        $kodeBull = strtoupper(trim((string) ($request->input('kode_bull') ?: $request->input('code'))));
        $kodeBatch = strtoupper(trim((string) $request->input('kode_batch', '')));
        $compositeCode = $kodeBatch ? "{$kodeBull}-{$kodeBatch}" : $kodeBull;

        // Jika kode sama persis sudah ada, pastikan unik
        $codeToSave = $request->filled('code')
            ? strtoupper(trim($request->code))
            : (BullStraw::where('code', $kodeBull)->exists() ? $compositeCode : $kodeBull);

        $request->merge([
            'code' => $codeToSave,
            'kode_bull' => $kodeBull,
            'kode_batch' => $kodeBatch ?: null,
        ]);

        $request->validate([
            'breed' => 'required|string|max:80',
            'kode_bull' => 'required|string|max:60',
            'kode_batch' => 'nullable|string|max:60',
            'code' => 'required|string|max:80|unique:bull_straws,code',
            'bull_name' => 'nullable|string|max:100',
            'producer' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'stock' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_STOCK],
        ]);

        BullStraw::create([
            'code' => $request->code,
            'kode_bull' => $request->kode_bull,
            'kode_batch' => $request->kode_batch,
            'bull_name' => trim((string) $request->bull_name) ?: ($request->breed . ' ' . $request->kode_bull),
            'breed' => $request->breed,
            'producer' => trim((string) $request->producer) ?: 'BBIB Singosari',
            'stock' => (int) $request->input('stock', 1),
            'is_active' => true,
            'notes' => $request->notes,
        ]);

        return back()->with('success', "Identitas Pejantan (Bull: {$request->kode_bull}) berhasil ditambahkan ke master straw Provinsi.");
    }

    public function update(Request $request, $id)
    {
        if (!auth()->check() || !auth()->user()->isAdminProvinsi()) {
            return back()->with('error', 'Master data straw pejantan hanya dapat diperbarui oleh Admin Provinsi.');
        }

        $straw = BullStraw::findOrFail($id);

        $kodeBull = strtoupper(trim((string) ($request->input('kode_bull') ?: $request->input('code') ?: $straw->effective_kode_bull)));
        $kodeBatch = strtoupper(trim((string) $request->input('kode_batch', '')));
        $codeToSave = $request->filled('code') ? strtoupper(trim($request->code)) : $straw->code;

        $request->merge([
            'code' => $codeToSave,
            'kode_bull' => $kodeBull,
            'kode_batch' => $kodeBatch ?: null,
        ]);

        $request->validate([
            'breed' => 'required|string|max:80',
            'kode_bull' => 'required|string|max:60',
            'kode_batch' => 'nullable|string|max:60',
            'code' => 'required|string|max:80|unique:bull_straws,code,' . $straw->id,
            'bull_name' => 'nullable|string|max:100',
            'producer' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'stock_to_add' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_STOCK],
            'is_active' => 'sometimes|boolean',
        ]);

        DB::transaction(function () use ($request, $id) {
            $straw = BullStraw::query()->lockForUpdate()->findOrFail($id);
            $stock = $this->stockAfterAddition($straw, (int) $request->input('stock_to_add'));

            $isActive = $request->has('is_active')
                ? $request->boolean('is_active')
                : ($straw->is_active || ($straw->stock === 0 && $stock > 0));

            $straw->update([
                'code' => $request->code,
                'kode_bull' => $request->kode_bull,
                'kode_batch' => $request->kode_batch,
                'bull_name' => trim((string) $request->bull_name) ?: ($request->breed . ' ' . $request->kode_bull),
                'breed' => $request->breed,
                'producer' => trim((string) $request->producer) ?: 'BBIB Singosari',
                'stock' => $stock,
                'is_active' => $isActive,
                'notes' => $request->notes,
            ]);
        });

        return back()->with('success', "Master Straw Pejantan ({$straw->kode_bull}) berhasil diperbarui.");
    }

    public function restock(Request $request, BullStraw $straw)
    {
        abort_unless($request->user()?->isAdminProvinsi(), 403);
        $request->merge(['restock_straw_id' => $straw->getKey()]);
        $validated = $request->validateWithBag('restock', [
            'stock_to_add' => ['required', 'integer', 'min:1', 'max:'.self::MAX_STOCK],
        ]);

        $straw = DB::transaction(function () use ($straw, $validated) {
            $locked = BullStraw::query()->lockForUpdate()->findOrFail($straw->getKey());
            $stock = $this->stockAfterAddition($locked, (int) $validated['stock_to_add'], 'restock');
            $locked->update([
                'stock' => $stock,
                'is_active' => $locked->is_active || $locked->stock === 0,
            ]);

            return $locked;
        });

        return back()->with('success', "Stok {$straw->display_label} sekarang {$straw->stock} unit.");
    }

    private function stockAfterAddition(BullStraw $straw, int $added, string $errorBag = 'default'): int
    {
        $stock = $straw->stock + $added;
        if ($stock > self::MAX_STOCK) {
            throw ValidationException::withMessages([
                'stock_to_add' => 'Total stok melebihi batas yang dapat disimpan.',
            ])->errorBag($errorBag);
        }

        return $stock;
    }

    public function destroy($id)
    {
        if (!auth()->check() || !auth()->user()->isAdminProvinsi()) {
            return back()->with('error', 'Master data straw pejantan hanya dapat dihapus oleh Admin Provinsi.');
        }

        $straw = BullStraw::findOrFail($id);
        $code = $straw->effective_kode_bull;

        if (PregnancyRecord::where('bull_straw_id', $straw->id)->exists()) {
            $straw->update(['is_active' => false]);

            return back()->with('info', "Master Straw {$code} sudah dipakai pada riwayat IB, sehingga dinonaktifkan (diarsipkan) alih-alih dihapus permanen.");
        }

        $straw->delete();

        return back()->with('success', "Master Straw Pejantan {$code} berhasil dihapus.");
    }
}
