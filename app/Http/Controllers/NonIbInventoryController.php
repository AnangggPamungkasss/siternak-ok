<?php

namespace App\Http\Controllers;

use App\Models\NonIbItem;
use App\Models\User;
use App\Services\NonIbInventory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NonIbInventoryController extends Controller
{
    public function index(Request $request, NonIbInventory $inventory)
    {
        $user = $request->user();
        $canManage = $user->isAdminProvinsi() && $user->can('manage-straws');
        $items = NonIbItem::query()->orderBy('name')->get();
        $balances = $inventory->balancesFor($user);
        $provinceBalances = $user->isAdminProvinsi() ? $inventory->provinceBalances() : collect();
        $operators = $user->isAdminKabupaten()
            ? User::role('inseminator')->where('is_active', true)->where('regency_id', $user->regency_id)->orderBy('name')->get()
            : collect();
        $movements = $inventory->movementsFor($user);

        return view('straws.non-ib-inventory', compact('user', 'canManage', 'items', 'balances', 'provinceBalances', 'operators', 'movements'));
    }

    public function storeItem(Request $request, NonIbInventory $inventory)
    {
        abort_unless($request->user()->isAdminProvinsi() && $request->user()->can('manage-straws'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:non_ib_items,name'],
            'unit' => ['required', 'string', 'max:30'],
            'usage_mode' => ['required', Rule::in(['per_ib', 'manual'])],
            'initial_stock' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:1000000'],
        ]);

        $item = NonIbItem::create([
            'name' => trim($data['name']),
            'unit' => trim($data['unit']),
            'usage_mode' => $data['usage_mode'],
            'is_active' => true,
        ]);
        $initialStock = (float) ($data['initial_stock'] ?? 0);
        if ($initialStock > 0) {
            $inventory->restock($item, $initialStock, $request->user(), 'Stok awal barang');
        }

        return back()->with('success', "Barang {$item->name} berhasil ditambahkan.");
    }

    public function updateItem(Request $request, NonIbItem $item)
    {
        abort_unless($request->user()->isAdminProvinsi() && $request->user()->can('manage-straws'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('non_ib_items', 'name')->ignore($item->id)],
            'unit' => ['required', 'string', 'max:30'],
            'usage_mode' => ['required', Rule::in(['per_ib', 'manual'])],
            'is_active' => ['required', 'boolean'],
        ]);
        $item->update([
            ...$data,
            'name' => trim($data['name']),
            'unit' => trim($data['unit']),
        ]);

        return back()->with('success', "Pengaturan barang {$item->name} berhasil diperbarui.");
    }

    public function restock(Request $request, NonIbItem $item, NonIbInventory $inventory)
    {
        abort_unless($request->user()->isAdminProvinsi() && $request->user()->can('manage-straws'), 403);
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $inventory->restock($item, (float) $data['quantity'], $request->user(), $data['notes'] ?? null);

        return back()->with('success', "Stok {$item->name} berhasil ditambahkan.");
    }

    public function transferToInseminator(Request $request, NonIbInventory $inventory)
    {
        abort_unless($request->user()->isAdminKabupaten(), 403);
        $data = $request->validate([
            'operator_id' => ['required', 'integer', 'exists:users,id'],
            'non_ib_item_id' => ['required', 'integer', 'exists:non_ib_items,id'],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $inventory->transferFromRegency(
            (int) $data['operator_id'],
            (int) $data['non_ib_item_id'],
            (float) $data['quantity'],
            $request->user(),
            $data['notes'] ?? null
        );

        return back()->with('success', 'Stok perlengkapan berhasil disalurkan ke inseminator.');
    }

    public function recordUsage(Request $request)
    {
        abort_unless($request->user()->isOperator(), 403);
        $data = $request->validate([
            'non_ib_item_id' => ['required', 'integer', 'exists:non_ib_items,id'],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $item = NonIbItem::query()->findOrFail((int) $data['non_ib_item_id']);
        app(NonIbInventory::class)->recordManualUsage(
            $item,
            (float) $data['quantity'],
            $request->user(),
            $data['notes'] ?? null
        );

        return back()->with('success', "Pemakaian {$item->name} berhasil dicatat.");
    }
}
