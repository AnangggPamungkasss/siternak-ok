<?php

namespace App\Http\Controllers;

use App\Services\StrawInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use App\Models\BullStraw;
use App\Models\BullStrawAudit;
use App\Models\Cow;
use App\Models\PregnancyRecord;
use App\Models\Regency;
use App\Models\StrawStockBalance;
use App\Models\StrawStockMovement;
use App\Models\User;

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

    public function distribution(Request $request, StrawInventory $inventory)
    {
        $filters = $request->validate(['search' => 'nullable|string|max:100']);
        $search = trim($filters['search'] ?? '');
        $user = $request->user();
        $balances = $inventory->balancesFor($user);
        if ($search !== '') {
            $term = Str::lower($search);
            $balances = $balances->filter(fn ($balance) => str_contains(Str::lower(
                "{$balance->location_label} {$balance->breed} {$balance->batch_label}"
            ), $term))->values();
        }
        $transferOptions = $inventory->transferOptionsFor($user);
        $movements = $inventory->movementsFor($user)->with('performer')->paginate(30)->withQueryString();
        $regencies = $user->isAdminProvinsi() ? Regency::query()->orderBy('name')->get() : collect();
        $operators = $user->isAdminKabupaten()
            ? User::role('inseminator')->where('is_active', true)->where('regency_id', $user->regency_id)->orderBy('name')->get()
            : collect();
        $canTransferToRegency = $user->isAdminProvinsi();
        $canTransferToInseminator = $user->isAdminKabupaten();

        return view('straws.distribution', compact(
            'balances',
            'transferOptions',
            'movements',
            'regencies',
            'operators',
            'search',
            'canTransferToRegency',
            'canTransferToInseminator',
        ));
    }

    public function transferToRegency(Request $request, StrawInventory $inventory)
    {
        abort_unless($request->user()?->isAdminProvinsi(), 403);
        $data = $request->validate([
            'regency_id' => ['required', 'integer', 'exists:regencies,id'],
            'stock_item' => ['required', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $inventory->transferFromProvince(
            (int) $data['regency_id'],
            $data['stock_item'],
            (int) $data['quantity'],
            $request->user(),
            $data['notes'] ?? null
        );

        return back()->with('success', 'Penyaluran stok ke kabupaten/kota berhasil dicatat.');
    }

    public function transferToInseminator(Request $request, StrawInventory $inventory)
    {
        abort_unless($request->user()?->isAdminKabupaten(), 403);
        $data = $request->validate([
            'operator_id' => ['required', 'integer', 'exists:users,id'],
            'stock_item' => ['required', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $inventory->transferFromRegency(
            (int) $data['operator_id'],
            $data['stock_item'],
            (int) $data['quantity'],
            $request->user(),
            $data['notes'] ?? null
        );

        return back()->with('success', 'Penyaluran stok ke inseminator berhasil dicatat.');
    }

    public function audits(Request $request)
    {
        abort_unless($request->user()?->isAdminProvinsi(), 403);
        $filters = $request->validate(['batch' => 'nullable|integer|min:1']);
        $batch = $filters['batch'] ?? null;
        $audits = BullStrawAudit::query()
            ->when($batch, fn ($query) => $query->where('bull_straw_id', $batch))
            ->latest('id')->paginate(20)->withQueryString();

        return view('straws.audits', compact('audits', 'batch'));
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

        $attributes = [
            'code' => $request->code,
            'kode_bull' => $request->kode_bull,
            'kode_batch' => $request->kode_batch,
            'bull_name' => trim((string) $request->bull_name) ?: ($request->breed . ' ' . $request->kode_bull),
            'breed' => $request->breed,
            'producer' => trim((string) $request->producer) ?: 'BBIB Singosari',
            'stock' => (int) $request->input('stock', 1),
            'is_active' => true,
            'notes' => $request->notes,
        ];

        DB::transaction(function () use ($attributes, $request) {
            $straw = BullStraw::create($attributes);
            BullStrawAudit::record($straw, 'Stok awal');
            if ($straw->stock > 0) {
                app(StrawInventory::class)->recordProvinceMovement(
                    'opening',
                    $straw,
                    $straw->stock,
                    $request->user(),
                    'Stok awal saat batch master dibuat.'
                );
            }
        });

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
            'stock_to_add' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_STOCK, 'prohibits:stock'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_STOCK],
            'original_stock' => ['required_with:stock', 'nullable', 'integer', 'min:0', 'max:'.self::MAX_STOCK],
            'is_active' => 'sometimes|boolean',
        ], [
            'stock.integer' => 'Stok akhir harus berupa bilangan bulat.',
            'stock.min' => 'Stok akhir tidak boleh negatif.',
            'original_stock.required_with' => 'Buka kembali formulir Edit untuk memeriksa stok terbaru.',
            'stock_to_add.prohibits' => 'Pilih salah satu antara koreksi stok dan penambahan stok.',
        ]);

        DB::transaction(function () use ($request, $id) {
            $straw = BullStraw::query()->lockForUpdate()->findOrFail($id);
            $originalStock = $straw->stock;
            $originalBreed = $straw->breed;
            $originalLabel = $straw->display_label;
            if ($request->filled('stock')) {
                if ($request->integer('original_stock') !== $straw->stock) {
                    throw ValidationException::withMessages([
                        'stock' => "Stok {$straw->display_label} sudah berubah menjadi {$straw->stock} unit. Buka kembali Edit dan periksa jumlahnya.",
                    ]);
                }
                $stock = $request->integer('stock');
            } else {
                $stock = $this->stockAfterAddition($straw, (int) $request->input('stock_to_add'));
            }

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
                'is_active' => $stock > 0 && $isActive,
                'notes' => $request->notes,
            ]);
            if ($originalBreed !== $straw->breed) {
                if ($originalStock > 0) {
                    app(StrawInventory::class)->recordProvinceMovement(
                        'correction',
                        $straw,
                        $originalStock,
                        $request->user(),
                        "Rumpun batch diubah dari {$originalBreed}; stok lama dikeluarkan dari pencatatan provinsi.",
                        false,
                        $originalBreed,
                        $originalLabel
                    );
                }
                if ($stock > 0) {
                    app(StrawInventory::class)->recordProvinceMovement(
                        'correction',
                        $straw,
                        $stock,
                        $request->user(),
                        "Stok dicatat ulang pada rumpun {$straw->breed} setelah perubahan identitas.",
                        true
                    );
                }
            } elseif ($stock !== $originalStock) {
                app(StrawInventory::class)->recordProvinceMovement(
                    'correction',
                    $straw,
                    abs($stock - $originalStock),
                    $request->user(),
                    'Koreksi jumlah stok batch dari '.$originalStock.' menjadi '.$stock.'.',
                    $stock > $originalStock
                );
            }
            $action = $request->filled('stock') ? 'Koreksi stok' : 'Tambah stok';
            BullStrawAudit::record($straw, $straw->wasChanged('stock') ? $action : 'Edit identitas');
        });

        return back()->with('success', "Master Straw Pejantan ({$straw->kode_bull}) berhasil diperbarui.");
    }

    public function damage(Request $request, StrawStockBalance $balance)
    {
        $user = $request->user();
        $owner = StrawInventory::userOwner($user);
        abort_unless($balance->owner_key === $owner['key'] && $balance->user_id === $user->id, 403);
        $data = $request->validateWithBag('damage', [
            'original_stock' => ['required', 'integer', 'min:1', 'max:'.self::MAX_STOCK],
            'quantity' => ['required', 'integer', 'min:1', 'lte:original_stock'],
            'reason' => 'required|string|max:500',
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'quantity.lte' => 'Jumlah rusak melebihi stok tersedia.',
            'photo.required' => 'Lampirkan foto straw yang rusak.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $path = $request->file('photo')->store('straw-damage', 'local');
        if (!$path) {
            return back()->with('error', 'Foto gagal disimpan. Silakan coba lagi.');
        }

        try {
            DB::transaction(function () use ($balance, $owner, $data, $path) {
                $locked = StrawStockBalance::where('owner_key', $owner['key'])
                    ->where('user_id', $owner['user_id'])->where('location_type', 'inseminator')
                    ->lockForUpdate()->findOrFail($balance->id);
                if ($locked->quantity !== (int) $data['original_stock']) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok atau status batch sudah berubah. Periksa kembali sebelum mencatat kerusakan.',
                    ])->errorBag('damage');
                }
                $locked->decrement('quantity', (int) $data['quantity']);
                StrawStockMovement::create([
                    'movement_type' => 'damage',
                    'from_owner_key' => $owner['key'],
                    'from_user_id' => $owner['user_id'],
                    'from_regency_id' => $locked->regency_id,
                    'from_label' => $owner['label'],
                    'to_label' => 'Straw rusak',
                    'bull_straw_id' => $locked->bull_straw_id,
                    'bull_straw_label' => $locked->bullStraw?->display_label ?? 'Batch belum tercatat',
                    'breed' => $locked->breed,
                    'quantity' => (int) $data['quantity'],
                    'performed_by' => $owner['user_id'],
                    'notes' => $data['reason'],
                    'damage_photo' => $path,
                ]);
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return back()->with('success', "{$data['quantity']} unit straw rusak dicatat dan dikurangi dari stok.");
    }

    public function damagePhoto(Request $request, int $movement, StrawInventory $inventory)
    {
        $record = $inventory->movementsFor($request->user())
            ->where('movement_type', 'damage')->findOrFail($movement);

        return $this->evidence($record->damage_photo);
    }

    public function photo(Request $request, BullStrawAudit $audit)
    {
        abort_unless($request->user()?->isAdminProvinsi(), 403);
        return $this->evidence($audit->damage_photo);
    }

    private function evidence(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
            BullStrawAudit::record($locked, 'Tambah stok');
            app(StrawInventory::class)->recordProvinceMovement(
                'restock',
                $locked,
                (int) $validated['stock_to_add'],
                request()->user(),
                'Penambahan stok melalui formulir tambah stok.'
            );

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

        return DB::transaction(function () use ($id) {
            $straw = BullStraw::query()->lockForUpdate()->findOrFail($id);
            $code = $straw->effective_kode_bull;

            if (PregnancyRecord::where('bull_straw_id', $straw->id)->exists()) {
                $straw->update(['is_active' => false]);
                BullStrawAudit::record($straw, 'Arsipkan straw');

                return back()->with('info', "Master Straw {$code} sudah dipakai pada riwayat IB, sehingga dinonaktifkan (diarsipkan) alih-alih dihapus permanen.");
            }

            $straw->delete();
            BullStrawAudit::record($straw, 'Hapus straw');

            return back()->with('success', "Master Straw Pejantan {$code} berhasil dihapus.");
        });
    }
}
