<?php

namespace App\Http\Controllers;

use App\Models\BullStraw;
use App\Models\Calf;
use App\Models\Cow;
use App\Models\NonIbItem;
use App\Models\PregnancyRecord;
use App\Models\Regency;
use App\Models\User;
use App\Support\WorkspaceNavigation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $admin = $user->isAdmin();
        abort_unless($admin ? $user->isAdminProvinsi() || $user->isAdminKabupaten() : $user->isOperator(), 403);

        return Inertia::render('Dashboard', [
            ...WorkspaceNavigation::forUser($user),
            'today' => today()->toDateString(),
            'hero' => asset('images/landing-peternakan-gorontalo.webp'),
            'success' => session('success'),
            'error' => session('error') ?: session('errors')?->first(),
            ...($admin ? ['tab' => $request->query('tab') === 'region' ? 'region' : 'home'] + $this->summary($user) : $this->agenda($request, $user)),
        ]);
    }

    private function summary(User $user): array
    {
        $areas = Regency::when($user->isAdminKabupaten(), fn ($q) => $q->whereKey($user->regency_id))
            ->orderBy('name')->get(['id', 'name']);
        $ids = $areas->modelKeys();

        // Count a cow once even if it has several services or multiple calves.
        $records = PregnancyRecord::join('cows', 'cows.id', '=', 'pregnancy_records.cow_id')
            ->whereIn('cows.regency_id', $ids);
        $services = (clone $records)->groupBy('cows.regency_id')
            ->selectRaw('cows.regency_id, count(distinct pregnancy_records.cow_id) as total')
            ->pluck('total', 'regency_id');
        $calves = Calf::join('pregnancy_records as pr', 'pr.id', '=', 'calves.pregnancy_record_id')
            ->join('cows', 'cows.id', '=', 'pr.cow_id')->whereIn('cows.regency_id', $ids)
            ->groupBy('cows.regency_id')->selectRaw('cows.regency_id, count(*) as total')
            ->pluck('total', 'regency_id');
        $due = (clone $records)->dueForReminder()->groupBy('cows.regency_id')
            ->selectRaw('cows.regency_id, count(*) as total')->pluck('total', 'regency_id');

        $active = (clone $records)->whereIn('status', PregnancyRecord::ACTIVE_PREGNANCY_STATUSES)
            ->whereNotIn('cows.current_status', Cow::EXIT_STATUSES)
            ->groupBy('cows.regency_id', 'cows.id')
            ->selectRaw('cows.regency_id, max(pregnancy_records.id) as latest_id');
        $counts = DB::query()->fromSub($active, 'active')
            ->join('pregnancy_records as pr', 'pr.id', '=', 'active.latest_id')
            ->groupBy('regency_id', 'pr.status')
            ->selectRaw('regency_id, pr.status, count(*) as total')->get()->groupBy('regency_id');

        return ['regions' => $areas->map(function ($area) use ($services, $calves, $due, $counts) {
            $id = $area->id;
            $byStage = $counts->get($id, collect())->pluck('total', 'status');

            return [
                'id' => $id, 'name' => $area->name,
                'ib' => (int) $services->get($id, 0),
                'calves' => (int) $calves->get($id, 0),
                'due' => (int) $due->get($id, 0),
                'stages' => array_map(fn ($s) => (int) $byStage->get($s, 0), PregnancyRecord::ACTIVE_PREGNANCY_STATUSES),
            ];
        })];
    }

    private function agenda(Request $request, User $user): array
    {
        $tab = $request->query('tab');
        $tab = in_array($tab, ['ib', 'history', 'schedule'], true) ? $tab : 'home';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 100);
        $match = function ($cow) use ($search) {
            $cow->where(fn ($q) => $q->where('name', 'like', "%$search%")
                ->orWhere('cow_nik', 'like', "%$search%")
                ->orWhereHas('farmer', fn ($f) => $f->where('name', 'like', "%$search%")));
        };
        $mine = PregnancyRecord::where('operator_id', $user->id)->whereHas('cow');
        $queue = (clone $mine)->inConfirmationQueue(Carbon::today());
        $ready = Cow::whereNotIn('current_status', Cow::EXIT_STATUSES)
            ->whereHas('pregnancyRecords', fn ($q) => $q->where('operator_id', $user->id))
            ->whereHas('latestPregnancy', fn ($q) => $q->whereIn('status', ['Gagal/Keguguran', 'Melahirkan (Selesai)']));
        $counts = ['ib' => (clone $ready)->count(), 'schedule' => (clone $queue)->count()];
        if ($tab === 'ib') {
            $query = $ready->with(['farmer', 'district'])->when($search !== '', $match)->latest('id');
        } else {
            $query = ($tab === 'history' ? $mine : $queue)
                ->when($search !== '', fn ($q) => $q->whereHas('cow', $match))
                ->with(['cow.farmer', 'cow.district']);
            if ($tab === 'history') {
                $query->latest('insemination_date');
            } else {
                $query->orderByRaw('case when status in (?, ?) then day90_date when status = ? then day180_date else day270_date end',
                    ['Pasca IB', 'Estimasi 30 Hari', 'Bunting (PKB 90 Hari)']);
            }
            $query->orderByDesc('id');
        }
        $items = $query->paginate(10, ['*'], 'p')->withQueryString();

        return [
            'tab' => $tab, 'search' => $search, 'counts' => $counts,
            'store' => route('pregnancy.store'),
            'straws' => $tab === 'ib' ? BullStraw::forInsemination($user)->map(fn ($s) => ['id' => $s->id, 'label' => $s->display_label.' · Stok '.$s->stock]) : [],
            'breeds' => \App\Services\InseminatorStock::strawBreeds(Cow::BREEDS),
            'supply_items' => $tab === 'ib'
                ? NonIbItem::query()->where('is_active', true)->where('usage_mode', 'per_ib')->orderBy('name')
                    ->get(['id', 'name', 'unit'])->map(fn ($item) => [
                        'id' => $item->id, 'name' => $item->name, 'unit' => $item->unit,
                    ])->values()
                : [],
            'previous' => $items->previousPageUrl(), 'next' => $items->nextPageUrl(),
            'items' => $items->getCollection()->map(function ($row) use ($tab) {
                $cow = $tab === 'ib' ? $row : $row->cow;
                $history = $tab === 'history';
                $stage = $history || $tab === 'ib' ? null : $row->reminder_stage_info;

                return [
                    'id' => $row->id, 'cow' => $cow->id, 'name' => $cow->name ?: $cow->cow_nik,
                    'owner' => $cow->farmer?->name, 'district' => $cow->district?->name,
                    'nik' => $cow->cow_nik,
                    'label' => $history ? $row->status_display_label : ($stage['label'] ?? 'IB ulang'),
                    'date' => ($history ? $row->insemination_date : ($stage['target_date'] ?? null))?->toDateString(),
                    'url' => $stage ? route('confirmations.index', ['record' => $row->id]) : route('cows.show', $cow),
                ];
            }),
        ];
    }
}
