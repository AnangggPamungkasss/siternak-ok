<?php

namespace App\Http\Controllers;

use App\Models\BullStraw;
use App\Models\Regency;
use App\Models\StrawProposal;
use App\Models\StrawStockBalance;
use App\Models\User;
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
        $proposals = StrawProposal::with('regency')
            ->when($local, fn ($q) => $q->where('regency_id', $user->regency_id))
            ->latest('id')->paginate(15);
        $operators = $local ? User::role('inseminator')->where('regency_id', $user->regency_id)
            ->where('is_active', true)->orderBy('name')->get() : collect();
        $breeds = BullStraw::distinct()->pluck('breed')->merge(StrawStockBalance::where('owner_key', 'province')->distinct()->pluck('breed'))
            ->map(fn ($breed) => StrawInventory::canonicalBreed($breed))->unique()->sort()->values();
        $stock = $user->isAdminProvinsi() ? $inventory->provinceOptions()->groupBy(fn ($row) => StrawInventory::canonicalBreed($row->breed))
            ->map(fn ($items) => $items->sum('quantity')) : collect();

        return view('straws.proposals', compact('user', 'proposals', 'operators', 'breeds', 'stock'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isAdminKabupaten(), 403);
        $data = $request->validate([
            'items' => 'required|array|min:1|max:200',
            'items.*.operator_id' => 'required|integer',
            'items.*.breed' => 'required|string|max:80',
            'items.*.quantity' => 'required|integer|min:1|max:1000000',
        ]);
        $operators = User::role('inseminator')->where('is_active', true)->where('regency_id', $user->regency_id)
            ->whereIn('id', array_column($data['items'], 'operator_id'))->pluck('name', 'id');

        $items = [];
        foreach ($data['items'] as $line) {
            if (! isset($operators[$line['operator_id']])) {
                throw ValidationException::withMessages(['items' => 'Pilih inseminator aktif dari kabupaten/kota Anda.']);
            }
            $items[] = [
                'operator_id' => (int) $line['operator_id'], 'operator' => $operators[$line['operator_id']],
                'breed' => StrawInventory::canonicalBreed($line['breed']), 'quantity' => (int) $line['quantity'],
            ];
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

    public function process(Request $request, StrawProposal $proposal, StrawInventory $inventory)
    {
        $user = $request->user();
        $action = $request->validate(['action' => 'required|in:verify,initial,approve,return'])['action'];
        DB::transaction(function () use ($proposal, $user, $action, $request, $inventory) {
            $proposal = StrawProposal::lockForUpdate()->findOrFail($proposal->id);
            $status = $proposal->status;
            $items = $proposal->items;
            $history = $proposal->history;
            $note = null;
            if ($action === 'verify') {
                abort_unless($user->isAdminProvinsi() && $user->can('manage-straws'), 403);
                abort_unless($status === 'diajukan', 409);
                $data = $request->validate(['allocated' => 'required|array|size:'.count($items), 'allocated.*' => 'required|integer|min:0']);
                $available = $inventory->provinceOptions()->groupBy(fn ($row) => StrawInventory::canonicalBreed($row->breed))
                    ->map(fn ($lots) => $lots->sum('quantity'))->all();
                foreach ($items as $i => &$item) {
                    $qty = $data['allocated'][$i] ?? null;
                    $balance = $available[$item['breed']] ?? 0;
                    if ($qty === null || $qty > min($balance, $item['quantity'])) {
                        throw ValidationException::withMessages(['allocated' => 'Alokasi melebihi permintaan atau sisa stok '.$item['breed'].'.']);
                    }
                    $item['allocated'] = (int) $qty;
                    $available[$item['breed']] = $balance - $qty;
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
}
