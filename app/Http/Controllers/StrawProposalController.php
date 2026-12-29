<?php

namespace App\Http\Controllers;

use App\Models\BullStraw;
use App\Models\NonIbItem;
use App\Models\Regency;
use App\Models\StrawProposal;
use App\Models\StrawStockBalance;
use App\Models\User;
use App\Services\NonIbInventory;
use App\Services\StrawInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StrawProposalController extends Controller
{
    public function index(Request $request, StrawInventory $inventory)
    {
        $user = $request->user();
        $local = $user->isAdminKabupaten();
        abort_unless($local || $user->isAdminProvinsi() || $user->hasAnyRole(['kabid', 'kepala_dinas']), 403);
        $dateFilters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'regency_id' => ['nullable', 'integer', 'exists:regencies,id'],
        ]);
        $selectedRegencyId = $user->isAdminProvinsi() && $request->filled('regency_id')
            ? (int) $dateFilters['regency_id']
            : null;
        $regencyCards = collect();
        if ($user->isAdminProvinsi()) {
            $proposalCounts = StrawProposal::query()
                ->when($request->filled('start_date'), fn ($q) => $q->whereDate('letter_date', '>=', $request->input('start_date')))
                ->when($request->filled('end_date'), fn ($q) => $q->whereDate('letter_date', '<=', $request->input('end_date')))
                ->select('regency_id')
                ->selectRaw('COUNT(*) as proposal_count')
                ->groupBy('regency_id')
                ->pluck('proposal_count', 'regency_id');
            $regencyCards = Regency::query()->whereIn('id', $proposalCounts->keys())->orderBy('name')->get()
                ->map(fn ($regency) => [
                    'id' => $regency->id,
                    'name' => $regency->name,
                    'proposal_count' => (int) $proposalCounts->get($regency->id),
                ]);
        }
        $proposals = StrawProposal::with('regency')
            ->when($local, fn ($q) => $q->where('regency_id', $user->regency_id))
            ->when($selectedRegencyId !== null, fn ($q) => $q->where('regency_id', $selectedRegencyId))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('letter_date', '>=', $request->input('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('letter_date', '<=', $request->input('end_date')))
            ->latest('id')->paginate(15)->withQueryString();
        $operators = $local ? User::role('inseminator')->where('regency_id', $user->regency_id)
            ->where('is_active', true)->orderBy('name')->get() : collect();
        $breeds = $this->proposalBreeds();
        $stock = $user->isAdminProvinsi() ? $inventory->provinceOptions()->groupBy(fn ($row) => StrawInventory::canonicalBreed($row->breed))
            ->map(fn ($items) => $items->sum('quantity')) : collect();
        $supplyItems = NonIbItem::query()->where('is_active', true)->orderBy('name')->get();
        $supplyStock = $user->isAdminProvinsi()
            ? app(NonIbInventory::class)->provinceBalances()->keyBy('non_ib_item_id')->map(fn ($balance) => (float) $balance->quantity)
            : collect();

        return view('straws.proposals', compact(
            'user',
            'proposals',
            'operators',
            'breeds',
            'stock',
            'supplyItems',
            'supplyStock',
            'dateFilters',
            'selectedRegencyId',
            'regencyCards'
        ));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isAdminKabupaten(), 403);
        $lines = $request->has('operator_rows')
            ? $this->matrixItems($request, $user)
            : $request->validate([
                'items' => 'required|array|min:1|max:200',
                'items.*.type' => 'nullable|in:ib,non_ib',
                'items.*.operator_id' => 'required|integer',
                'items.*.breed' => 'nullable|string|max:80',
                'items.*.supply_id' => 'nullable|integer',
                'items.*.quantity' => 'required|numeric|min:0.001|max:1000000',
            ])['items'];
        foreach ($lines as $index => $line) {
            if (($line['type'] ?? 'ib') === 'ib' && (float) $line['quantity'] !== floor((float) $line['quantity'])) {
                throw ValidationException::withMessages(["items.{$index}.quantity" => 'Permintaan straw harus berupa jumlah dosis bulat.']);
            }
            if (($line['type'] ?? 'ib') === 'ib' && trim((string) ($line['breed'] ?? '')) === '') {
                throw ValidationException::withMessages(["items.{$index}.breed" => 'Rumpun straw wajib dipilih.']);
            }
            if (($line['type'] ?? 'ib') === 'non_ib' && empty($line['supply_id'])) {
                throw ValidationException::withMessages(["items.{$index}.supply_id" => 'Pilih barang non-IB.']);
            }
        }
        $operators = User::role('inseminator')->where('is_active', true)->where('regency_id', $user->regency_id)
            ->whereIn('id', array_column($lines, 'operator_id'))->pluck('name', 'id');
        $requestedSupplies = NonIbItem::query()->where('is_active', true)
            ->whereIn('id', collect($lines)->where('type', 'non_ib')->pluck('supply_id')->filter())
            ->get()->keyBy('id');

        $items = [];
        foreach ($lines as $index => $line) {
            if (! isset($operators[$line['operator_id']])) {
                throw ValidationException::withMessages(['items' => 'Pilih inseminator aktif dari kabupaten/kota Anda.']);
            }
            if (($line['type'] ?? 'ib') === 'non_ib') {
                $supply = $requestedSupplies->get((int) $line['supply_id']);
                if (! $supply) {
                    throw ValidationException::withMessages(["items.{$index}.supply_id" => 'Barang non-IB tidak ditemukan atau sudah nonaktif.']);
                }
                $items[] = [
                    'type' => 'non_ib',
                    'operator_id' => (int) $line['operator_id'],
                    'operator' => $operators[$line['operator_id']],
                    'supply_id' => $supply->id,
                    'item' => $supply->name,
                    'unit' => $supply->unit,
                    'quantity' => round((float) $line['quantity'], 3),
                ];
            } else {
                $items[] = [
                    'type' => 'ib',
                    'operator_id' => (int) $line['operator_id'], 'operator' => $operators[$line['operator_id']],
                    'breed' => StrawInventory::canonicalBreed($line['breed']), 'quantity' => (int) $line['quantity'],
                ];
            }
        }

        $proposal = DB::transaction(function () use ($user, $items) {
            // All districts lock the same row before counting, including the first submission of a month.
            Regency::query()->orderBy('id')->lockForUpdate()->firstOrFail();
            $submitted = now('Asia/Makassar')->toImmutable();
            $start = $submitted->startOfMonth();
            $timezone = config('app.timezone');
            $sequence = StrawProposal::where('created_at', '>=', $start->setTimezone($timezone))
                ->where('created_at', '<', $start->addMonth()->setTimezone($timezone))
                ->count() + 1;

            // Older manually entered numbers can already use this format.
            do {
                $number = sprintf('IB-%s-%03d', $submitted->format('Ymd'), $sequence++);
            } while (StrawProposal::where('letter', $number)->exists());

            $proposal = new StrawProposal([
                'regency_id' => $user->regency_id,
                'letter' => $number,
                'letter_date' => $submitted->toDateString(),
                'items' => $items,
                'status' => 'diajukan',
                'history' => [$this->event($user, 'Diajukan')],
            ]);
            $proposal->created_at = $submitted->setTimezone($timezone);
            $proposal->save();

            return $proposal;
        }, 3);

        return redirect()->route('straws.proposals')
            ->with('success', "Pengajuan {$proposal->letter} dikirim untuk diverifikasi provinsi.");
    }

    public function cancel(Request $request, StrawProposal $proposal)
    {
        $user = $request->user();
        abort_unless($user->isAdminKabupaten(), 403);
        abort_unless((int) $proposal->regency_id === (int) $user->regency_id, 403);

        DB::transaction(function () use ($proposal, $user) {
            $proposal = StrawProposal::lockForUpdate()->findOrFail($proposal->id);
            abort_unless((int) $proposal->regency_id === (int) $user->regency_id, 403);
            abort_unless($proposal->status === 'diajukan', 409);

            $history = $proposal->history ?? [];
            $history[] = $this->event($user, 'Dibatalkan oleh pemohon');
            $proposal->update(['status' => 'dibatalkan', 'history' => $history]);
        }, 3);

        return back()->with('success', 'Usulan berhasil dibatalkan.');
    }

    public function process(Request $request, StrawProposal $proposal, StrawInventory $inventory, NonIbInventory $nonIbInventory)
    {
        $user = $request->user();
        $action = $request->validate(['action' => 'required|in:verify,initial,approve,return'])['action'];
        DB::transaction(function () use ($proposal, $user, $action, $request, $inventory, $nonIbInventory) {
            $proposal = StrawProposal::lockForUpdate()->findOrFail($proposal->id);
            $status = $proposal->status;
            $items = $proposal->items;
            $history = $proposal->history;
            $note = null;
            if ($action === 'verify') {
                abort_unless($user->isAdminProvinsi() && $user->can('manage-straws'), 403);
                abort_unless($status === 'diajukan', 409);
                $data = $request->validate([
                    'allocated' => 'required|array|size:'.count($items),
                    'allocated.*' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
                ]);
                $available = $inventory->provinceOptions()->groupBy(fn ($row) => StrawInventory::canonicalBreed($row->breed))
                    ->map(fn ($lots) => $lots->sum('quantity'))->all();
                $supplyAvailable = $nonIbInventory->provinceBalances()
                    ->mapWithKeys(fn ($balance) => [$balance->non_ib_item_id => (float) $balance->quantity])->all();
                foreach ($items as $i => &$item) {
                    $qty = $data['allocated'][$i] ?? null;
                    $isSupply = ($item['type'] ?? 'ib') === 'non_ib';
                    $key = $isSupply ? $item['supply_id'] : $item['breed'];
                    $balance = $isSupply ? ($supplyAvailable[$key] ?? 0) : ($available[$key] ?? 0);
                    $requested = (float) $item['quantity'];
                    if (! $isSupply && (float) $qty !== floor((float) $qty)) {
                        throw ValidationException::withMessages(['allocated' => 'Alokasi straw harus berupa dosis bulat.']);
                    }
                    if ($qty === null || (float) $qty > min($balance, $requested)) {
                        throw ValidationException::withMessages([
                            'allocated' => 'Alokasi melebihi permintaan atau sisa stok '.($isSupply ? $item['item'] : $item['breed']).'.',
                        ]);
                    }
                    $item['allocated'] = $isSupply ? round((float) $qty, 3) : (int) $qty;
                    if ($isSupply) {
                        $supplyAvailable[$key] = $balance - (float) $qty;
                    } else {
                        $available[$key] = $balance - (int) $qty;
                    }
                }
                unset($item);
                $next = 'menunggu_kabid';
                $label = 'Diverifikasi provinsi';
            } elseif ($action === 'return') {
                abort_unless(($status === 'menunggu_kabid' && $user->hasRole('kabid')) ||
                    ($status === 'menunggu_kepala_dinas' && $user->hasRole('kepala_dinas')), 403);
                $note = $request->validate(['note' => 'required|string|max:500'])['note'];
                $next = 'diajukan';
                $label = 'Dikembalikan untuk verifikasi ulang';
            } elseif ($action === 'initial') {
                abort_unless($user->hasRole('kabid'), 403);
                abort_unless($status === 'menunggu_kabid', 409);
                $next = 'menunggu_kepala_dinas';
                $label = 'Diketahui Kabid';
            } else {
                abort_unless($user->hasRole('kepala_dinas'), 403);
                abort_unless($status === 'menunggu_kepala_dinas', 409);
                $lots = $inventory->provinceOptions()->groupBy(fn ($row) => StrawInventory::canonicalBreed($row->breed));
                foreach ($items as $item) {
                    if (($item['type'] ?? 'ib') === 'non_ib') {
                        if (($item['allocated'] ?? 0) > 0) {
                            $nonIbInventory->transferFromProvince(
                                $proposal->regency_id,
                                (int) $item['supply_id'],
                                (float) $item['allocated'],
                                $user,
                                'Usulan #'.$proposal->id.' · '.$proposal->letter.' · '.$item['operator']
                            );
                        }

                        continue;
                    }
                    $remaining = $item['allocated'];
                    foreach ($lots->get($item['breed'], []) as $lot) {
                        $qty = min($remaining, $lot->quantity);
                        if ($qty > 0) {
                            $inventory->transferFromProvince($proposal->regency_id, $lot->item_key, $qty, $user,
                                'Usulan #'.$proposal->id.' · '.$proposal->letter.' · '.$item['operator']);
                            $lot->quantity -= $qty;
                            $remaining -= $qty;
                        }
                    }
                    if ($remaining > 0) {
                        throw ValidationException::withMessages(['stock' => 'Stok berubah. Kembalikan usulan ke provinsi untuk verifikasi ulang.']);
                    }
                }
                $next = 'disetujui';
                $label = 'Disetujui Kepala Dinas';
            }
            $history[] = $this->event($user, $label, $note);
            $proposal->update(['status' => $next, 'items' => $items, 'history' => $history]);
        }, 3);

        return back()->with('success', 'Status usulan berhasil diperbarui.');
    }

    private function event(User $actor, string $label, ?string $note = null): array
    {
        return ['actor_id' => $actor->id, 'actor' => $actor->name, 'label' => $label, 'note' => $note, 'time' => now()->toIso8601String()];
    }

    private function proposalBreeds()
    {
        return BullStraw::distinct()->pluck('breed')
            ->merge(StrawStockBalance::where('owner_key', 'province')->distinct()->pluck('breed'))
            ->map(fn ($breed) => StrawInventory::canonicalBreed($breed))->unique()->sort()->values();
    }

    private function matrixItems(Request $request, User $user): array
    {
        $breeds = $this->proposalBreeds();
        $supplies = NonIbItem::query()->where('is_active', true)->orderBy('name')->get()->keyBy('id');
        $rows = $request->validate([
            'operator_rows' => ['required', 'array', 'min:1', 'max:100'],
            'operator_rows.*.operator_id' => ['required', 'integer', 'distinct'],
            'operator_rows.*.breeds' => ['nullable', 'array'],
            'operator_rows.*.breeds.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'operator_rows.*.supplies' => ['nullable', 'array'],
            'operator_rows.*.supplies.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ])['operator_rows'];
        $operatorNames = User::role('inseminator')->where('is_active', true)
            ->where('regency_id', $user->regency_id)
            ->whereIn('id', collect($rows)->pluck('operator_id')->unique())
            ->pluck('name', 'id');
        $items = [];

        foreach ($rows as $rowIndex => $row) {
            $operatorId = (int) $row['operator_id'];
            if (! isset($operatorNames[$operatorId])) {
                throw ValidationException::withMessages([
                    "operator_rows.{$rowIndex}.operator_id" => 'Pilih inseminator aktif dari kabupaten/kota Anda.',
                ]);
            }

            foreach ($row['breeds'] ?? [] as $column => $quantity) {
                $breedIndex = filter_var((string) $column, FILTER_VALIDATE_INT);
                if ($breedIndex === false || ! $breeds->has($breedIndex)) {
                    throw ValidationException::withMessages([
                        "operator_rows.{$rowIndex}.breeds" => 'Rumpun straw yang dipilih tidak valid.',
                    ]);
                }
                if ($quantity === null || (float) $quantity === 0.0) {
                    continue;
                }
                if ((float) $quantity !== floor((float) $quantity)) {
                    throw ValidationException::withMessages([
                        "operator_rows.{$rowIndex}.breeds.{$column}" => 'Permintaan straw harus berupa jumlah dosis bulat.',
                    ]);
                }
                $items[] = [
                    'type' => 'ib',
                    'operator_id' => $operatorId,
                    'breed' => $breeds->get($breedIndex),
                    'quantity' => $quantity,
                ];
            }

            foreach ($row['supplies'] ?? [] as $supplyKey => $quantity) {
                $supplyId = filter_var((string) $supplyKey, FILTER_VALIDATE_INT);
                if ($supplyId === false || ! $supplies->has($supplyId)) {
                    throw ValidationException::withMessages([
                        "operator_rows.{$rowIndex}.supplies" => 'Barang non-IB yang dipilih tidak valid.',
                    ]);
                }
                if ($quantity === null || (float) $quantity === 0.0) {
                    continue;
                }
                $items[] = [
                    'type' => 'non_ib',
                    'operator_id' => $operatorId,
                    'supply_id' => $supplyId,
                    'quantity' => $quantity,
                ];
            }
        }

        if ($items === []) {
            throw ValidationException::withMessages(['operator_rows' => 'Isi minimal satu jumlah barang untuk diajukan.']);
        }
        if (count($items) > 200) {
            throw ValidationException::withMessages(['operator_rows' => 'Maksimal 200 jenis barang per usulan.']);
        }

        return $items;
    }
}
