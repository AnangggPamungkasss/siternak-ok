<?php

namespace App\Http\Controllers;

use App\Services\InseminatorStock;
use App\Services\NonIbInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Models\Cow;
use App\Models\Farmer;
use App\Models\NonIbItem;
use App\Models\Regency;
use App\Models\District;
use App\Models\Village;
use App\Models\PregnancyRecord;
use App\Models\User;
use App\Models\BullStraw;
use App\Models\BullStrawAudit;
use App\Services\CattleNikGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CowController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $search = $request->query('search');
        $nikStatus = $request->query('nik_status');
        $regencyId = $request->query('regency_id');
        $breedFilter = $request->query('breed');

        if ($user && $user->isAdminKabupaten()) {
            $regencyId = $user->regency_id;
        }

        $farmerColumns = $user?->can('view-farmer-private-data') ? ['*'] : ['id', 'name'];
        $query = Cow::forOperator($user)
            ->with([
            'farmer' => fn($q) => $q->select($farmerColumns),
                'regency',
                'district',
                'village',
                'latestPregnancy',
                'pregnancyRecords.operator',
            ]);

        if ($search) {
            $query->where(function ($sq) use ($search, $user) {
                $sq->where('cow_nik', 'LIKE', "%{$search}%")
                    ->orWhere('name', 'LIKE', "%{$search}%")
                    ->orWhereHas('farmer', function ($q) use ($search, $user) {
                        $q->where('name', 'LIKE', "%{$search}%");
                        if ($user?->can('view-farmer-private-data')) {
                            $q->orWhere('nik', 'LIKE', "%{$search}%");
                        }
                    });
            });
        }

        if ($regencyId && !($user && $user->isAdminKabupaten())) {
            $query->where('regency_id', $regencyId);
        }

        if ($breedFilter) {
            $query->where('breed', $breedFilter);
        }

        if ($nikStatus === 'without_nik') {
            $query->whereHas('farmer', function ($q) {
                $q->whereNull('nik')->orWhere('nik', '');
            });
        } elseif ($nikStatus === 'with_nik') {
            $query->whereHas('farmer', function ($q) {
                $q->whereNotNull('nik')->where('nik', '!=', '');
            });
        }

        $exitStatuses = implode(',', array_fill(0, count(Cow::EXIT_STATUSES), '?'));
        $cows = $query
            ->orderByRaw("CASE WHEN current_status IN ({$exitStatuses}) THEN 1 ELSE 0 END", Cow::EXIT_STATUSES)
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $regencies = ($user && $user->isAdminKabupaten())
            ? Regency::where('id', $user->regency_id)->get()
            : Regency::orderBy('name')->get();

        $breeds = Cow::BREEDS;

        return view('cows.index', compact(
            'cows',
            'search',
            'nikStatus',
            'regencyId',
            'breedFilter',
            'regencies',
            'breeds'
        ));
    }

    public function create(Request $request)
    {
        $user = auth()->user();

        if (!$user || !$user->canOperate()) {
            return redirect()->route('dashboard')->with('error', 'Akses dibatasi: Input laporan IB hanya dapat dilakukan oleh Inseminator atau Admin Dinas.');
        }

        $isAdminKab = $user->isAdminKabupaten();

        // Inseminator bebas pilih wilayah (lintas kabupaten); Admin Kab/Kota terkunci pada kabupatennya
        $farmers = ($isAdminKab
            ? Farmer::where('regency_id', $user->regency_id)->where('is_active', true)
            : Farmer::where('is_active', true))
            ->with(['village:id,name', 'cows' => fn($q) => $q->select('id', 'farmer_id', 'cow_nik', 'name', 'breed', 'current_status')->latest()])
            ->withCount('cows')
            ->orderBy('name')
            ->get();

        $regencies = $isAdminKab
            ? Regency::where('id', $user->regency_id)->with('districts.villages')->get()
            : Regency::with('districts.villages')->orderBy('name')->get();

        $districts = $isAdminKab
            ? District::where('regency_id', $user->regency_id)->with('villages')->get()
            : District::with('villages')->get();

        $operators = $isAdminKab
            ? User::role('inseminator')->where('regency_id', $user->regency_id)->orderBy('name')->get()
            : User::role('inseminator')->orderBy('name')->get();

        $straws = BullStraw::forInsemination($user);
        $ibSupplyItems = NonIbItem::query()->where('is_active', true)->where('usage_mode', 'per_ib')->orderBy('name')->get();
        $breeds = Cow::BREEDS;

        // Opsi IB Lanjutan (IB ke-2, dst.) jika datang dari tombol "Input IB Lanjutan"
        $selectedCow = null;
        if ($request->filled('cow_id')) {
            $candidate = Cow::with(['farmer', 'regency', 'district', 'village', 'pregnancyRecords'])
                ->findOrFail($request->integer('cow_id'));
            Gate::authorize('recordInsemination', $candidate);
            $selectedCow = $candidate->canReceiveNextIb() ? $candidate : null;
        }

        return view('cows.create', compact(
            'farmers',
            'regencies',
            'districts',
            'operators',
            'straws',
            'ibSupplyItems',
            'breeds',
            'selectedCow'
        ));
    }

    public function getAutoNik(Request $request)
    {
        $villageId = $request->query('village_id');

        if (!$villageId) {
            return response()->json(['error' => 'ID Desa/Kelurahan diperlukan.'], 400);
        }

        $village = Village::find($villageId);

        if (!$village) {
            return response()->json(['error' => 'Desa/Kelurahan tidak ditemukan.'], 404);
        }

        $nik = CattleNikGenerator::generate((int) $village->id);

        return response()->json(['nik' => $nik]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        if (!$user || !$user->canOperate()) {
            return redirect()->route('dashboard')->with('error', 'Akses dibatasi: Input laporan IB hanya dapat dilakukan oleh Inseminator atau Admin Dinas.');
        }

        $farmerMode = $request->input('farmer_mode', 'existing');
        $strawMode = $request->input('straw_mode', 'master');

        $rules = [
            'farmer_mode' => ['nullable', 'in:existing,custom'],
            'village_id' => ['required', 'exists:villages,id'],
            'name' => ['nullable', 'string', 'max:100'],
            'breed' => ['required', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'insemination_date' => ['nullable', 'date', 'before_or_equal:today'],
            'straw_mode' => ['nullable', 'in:master,custom'],
            'bull_straw_id' => ['nullable', 'exists:bull_straws,id'],
            'semen_code' => ['nullable', 'string', 'max:100'],
            'straw_rumpun' => ['nullable', 'string', 'max:80'],
            'straw_kode_bull' => ['nullable', 'string', 'max:80'],
            'straw_kode_batch' => ['nullable', 'string', 'max:80'],
            'straw_producer' => ['nullable', 'string', 'max:100'],
            'operator_id' => ['nullable', 'integer', 'exists:users,id'],
            'officer_name' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'supply_usage' => ['nullable', 'array'],
            'supply_usage.*' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:1000000'],
        ];

        if ($farmerMode === 'custom') {
            $rules['custom_farmer_name'] = ['required', 'string', 'max:100'];
            $rules['custom_farmer_nik'] = ['nullable', 'digits:16', 'unique:farmers,nik'];
            $rules['custom_farmer_phone'] = ['nullable', 'string', 'max:30'];
        } else {
            $rules['farmer_id'] = ['required', 'exists:farmers,id'];
        }

        // B2: Rumpun Pejantan*, Kode Bull*, & Kode Batch* wajib diisi saat input IB
        if ($request->filled('insemination_date')) {
            if ($strawMode === 'master') {
                $rules['bull_straw_id'] = ['required_without:semen_code', 'nullable', 'exists:bull_straws,id'];
            } else {
                $rules['straw_rumpun'] = ['required', 'string', 'max:80'];
                $rules['straw_kode_bull'] = ['required', 'string', 'max:120'];
                $rules['straw_kode_batch' ]= ['required', 'string', 'max:120'];
            }
        }

        $request->validate($rules, [
            'bull_straw_id.required_without' => 'Pilih Master Straw Pejantan Provinsi atau gunakan mode Straw Custom.',
            'straw_rumpun.required' => 'Rumpun Pejantan wajib diisi (*).',
            'straw_kode_bull.required' => 'Kode Bull wajib diisi (*) sesuai kode pada batang straw.',
            'straw_kode_batch.required' => 'Kode Batch wajib diisi (*).',
        ]);

        $village = Village::with('district.regency')->findOrFail($request->village_id);
        $regencyId = $village->district->regency_id ?? null;

        // Admin Kab/Kota tetap terkunci pada kabupatennya; Inseminator bebas lintas kabupaten
        if ($user->isAdminKabupaten() && $regencyId != $user->regency_id) {
            return back()->with('error', 'Admin Kabupaten/Kota hanya dapat mendaftarkan data di wilayah Kabupaten/Kota sendiri.');
        }

        $operator = $user->resolveInseminator($request->input('operator_id'));

        $farmer = null;
        if ($farmerMode !== 'custom') {
            $farmer = Farmer::where('is_active', true)->findOrFail($request->farmer_id);
            if ($user->isAdminKabupaten() && (int) $farmer->regency_id !== $user->getScopeRegencyId()) {
                return back()->withErrors(['farmer_id' => 'Peternak harus berada di wilayah Kabupaten/Kota Anda.']);
            }
        }

        try {
            [$cow, $record] = DB::transaction(function () use ($request, $strawMode, $farmer, $village, $regencyId, $operator, $user) {
                Village::query()->lockForUpdate()->findOrFail($village->id);

                if ($farmer === null) {
                    $customNik = trim((string) $request->input('custom_farmer_nik', ''));
                    $farmer = Farmer::create([
                        'nik' => $customNik !== '' ? $customNik : null,
                        'name' => trim($request->input('custom_farmer_name')),
                        'phone' => trim((string) $request->input('custom_farmer_phone', '')) ?: null,
                        'address' => ($village->district->regency && str_contains(strtolower($village->district->regency->name), 'kota') ? 'Kel. ' : 'Desa ') . $village->name,
                        'regency_id' => $regencyId,
                        'district_id' => $village->district_id,
                        'village_id' => $village->id,
                    ]);
                }

                // 3. Auto-generate Nama Panggilan Sapi jika dikosongkan -> "[Nama Pemilik] 1", "[Nama Pemilik] 2", dst.
                $cowName = trim((string) $request->input('name', ''));
                if ($cowName === '') {
                    $cowName = Cow::generateDefaultName($farmer);
                }

                $cowNik = CattleNikGenerator::generate($village->id);
                $currentStatus = $request->filled('insemination_date') ? 'Pasca IB' : 'Tidak Bunting';
                $record = null;

                $cow = Cow::create([
                    'cow_nik' => $cowNik,
                    'name' => $cowName,
                    'breed' => $request->breed,
                    'birth_date' => $request->birth_date,
                    'farmer_id' => $farmer->id,
                    'regency_id' => $regencyId,
                    'district_id' => $village->district_id,
                    'village_id' => $village->id,
                    'current_status' => $currentStatus,
                ]);

                // 4. Buat Rekam Inseminasi Buatan (IB ke-1) jika Tanggal Inseminasi diisi
                if ($request->filled('insemination_date')) {
                    $ibDate = Carbon::parse($request->insemination_date);
                    $officerName = $operator?->name ?? (trim((string) $request->input('officer_name', '')) ?: $user->name);

                    $strawData = self::resolveStrawPayload($request, $strawMode);
                    $personalStockId = null;
                    $stockMovementId = null;
                    $usePersonalStock = $request->boolean('use_personal_stock')
                        || ($user->isOperator() && !$user->isAdmin());
                    if ($usePersonalStock) {
                        $reservation = InseminatorStock::reserve(
                            $operator,
                            $strawData['straw_rumpun'],
                            $strawData['bull_straw_id'],
                            $user
                        );
                        $personalStockId = $reservation['snapshot_id'];
                        $stockMovementId = $reservation['movement_id'];
                    } elseif (!empty($strawData['bull_straw_id'])) {
                        $stockMovementId = self::consumeMasterStraw((int) $strawData['bull_straw_id'], $user);
                    }

                    $record = PregnancyRecord::create([
                        'cow_id' => $cow->id,
                        'operator_id' => $operator?->id,
                        'ib_ke' => 1,
                        'insemination_date' => $ibDate->format('Y-m-d'),
                        'semen_code' => $strawData['semen_code'],
                        'inseminator_stock_id' => $personalStockId,
                        'straw_stock_movement_id' => $stockMovementId,
                        'bull_straw_id' => $strawData['bull_straw_id'],
                        'straw_rumpun' => $strawData['straw_rumpun'],
                        'straw_kode_bull' => $strawData['straw_kode_bull'],
                        'straw_kode_batch' => $strawData['straw_kode_batch'],
                        'straw_producer' => $strawData['straw_producer'],
                        'is_custom_straw' => $strawData['is_custom_straw'],
                        'day30_date' => $ibDate->copy()->addDays(30)->format('Y-m-d'),
                        'day90_date' => $ibDate->copy()->addDays(90)->format('Y-m-d'),
                        'day180_date' => $ibDate->copy()->addDays(180)->format('Y-m-d'),
                        'day245_date' => $ibDate->copy()->addDays(245)->format('Y-m-d'),
                        'day270_date' => $ibDate->copy()->addDays(270)->format('Y-m-d'),
                        'estimated_birth_date' => $ibDate->copy()->addDays(271)->format('Y-m-d'),
                        'birth_window_end_date' => $ibDate->copy()->addDays(330)->format('Y-m-d'),
                        'status' => 'Pasca IB',
                        'officer_name' => $officerName,
                        'notes' => $request->notes ?: 'Pendaftaran sapi betina baru beserta laporan Inseminasi Buatan (IB ke-1).',
                    ]);
                    if ($stockMovementId) {
                        DB::table('straw_stock_movements')
                            ->where('id', $stockMovementId)
                            ->update(['pregnancy_record_id' => $record->id]);
                    }
                    $supplyUsage = array_filter(
                        (array) $request->input('supply_usage', []),
                        fn ($quantity) => is_numeric($quantity) && (float) $quantity > 0
                    );
                    if ($supplyUsage !== []) {
                        app(NonIbInventory::class)->consumeForInsemination($operator, $supplyUsage, $user, $record->id);
                    }

                    // Jika input backdate, otomatis sesuaikan tahap berdasarkan tanggal_inseminasi
                    $record->checkAndAutoAdvance();
                }

                return [$cow->setRelation('farmer', $farmer), $record];
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            report($e);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat mendaftar sapi.');
        }

        if ($record && $user->isOperator() && !$user->isAdmin()) {
            session()->put('operator_new_ib_record_id', $record->id);
        }

        if ($user->isOperator() && !$user->isAdmin() && $request->input('redirect_to') === 'dashboard') {
            return redirect()
                ->route('dashboard')
                ->with('success', "Laporan IB berhasil tersimpan! Sapi: {$cow->name} ({$cow->cow_nik}) · Pemilik: {$cow->farmer->name}.");
        }

        return redirect()
            ->route('cows.show', $cow->id)
            ->with('success', "Sapi betina '{$cow->name}' berhasil didaftarkan dengan NIK Otomatis: {$cow->cow_nik}");
    }

    public static function consumeMasterStraw(int $bullStrawId, User $actor): int
    {
        return DB::transaction(function () use ($bullStrawId, $actor) {
            $straw = BullStraw::whereKey($bullStrawId)->lockForUpdate()->firstOrFail();

            if ((int) $straw->stock < 1) {
                throw ValidationException::withMessages([
                    'bull_straw_id' => 'Stok straw ' . $straw->display_label . ' sudah habis.',
                ]);
            }

            if (!$straw->is_active) {
                throw ValidationException::withMessages([
                    'bull_straw_id' => 'Straw master yang dipilih sudah nonaktif.',
                ]);
            }

            $remainingStock = $straw->stock - 1;
            $straw->update([
                'stock' => $remainingStock,
                'is_active' => $remainingStock > 0,
            ]);
            BullStrawAudit::record($straw, 'Pemakaian IB');

            return app(\App\Services\StrawInventory::class)->recordProvinceMovement(
                'usage',
                $straw,
                1,
                $actor,
                'Pemakaian IB langsung dari gudang provinsi.'
            );
        });
    }

    public static function resolveStrawPayload(Request $request, string $strawMode = 'master'): array
    {
        $bullStraw = null;

        if ($strawMode === 'master') {
            if ($request->filled('bull_straw_id')) {
                $bullStraw = BullStraw::find($request->bull_straw_id)
                    ?? throw ValidationException::withMessages(['bull_straw_id' => 'Straw master tidak tersedia.']);
            } elseif ($request->filled('semen_code')) {
                $bullStraw = BullStraw::where('code', $request->semen_code)
                    ->orWhere('kode_bull', $request->semen_code)
                    ->first();
            }
        }

        if (!$bullStraw && $request->input('straw_mode') === 'master') {
            throw ValidationException::withMessages(['bull_straw_id' => 'Pilih straw master yang tersedia.']);
        }

        if ($bullStraw) {
            $kodeBull = $bullStraw->effective_kode_bull;
            $kodeBatch = $bullStraw->kode_batch;
            $semenCode = $bullStraw->code ?: trim($kodeBull . ($kodeBatch ? " / {$kodeBatch}" : ''));

            return [
                'bull_straw_id' => $bullStraw->id,
                'straw_rumpun' => $bullStraw->breed,
                'straw_kode_bull' => $kodeBull,
                'straw_kode_batch' => $kodeBatch,
                'straw_producer' => $bullStraw->producer,
                'semen_code' => $semenCode,
                'is_custom_straw' => false,
            ];
        }

        $rumpun = trim((string) $request->input('straw_rumpun', '')) ?: null;
        $kodeBull = trim((string) $request->input('straw_kode_bull', '')) ?: trim((string) $request->input('semen_code', '')) ?: null;
        $kodeBatch = trim((string) $request->input('straw_kode_batch', '')) ?: null;
        $producer = trim((string) $request->input('straw_producer', '')) ?: null;

        $semenCode = trim((string) $request->input('semen_code', ''));
        if ($semenCode === '') {
            $semenCode = trim(implode(' / ', array_filter([$kodeBull, $kodeBatch]))) ?: null;
        }

        return [
            'bull_straw_id' => null,
            'straw_rumpun' => $rumpun,
            'straw_kode_bull' => $kodeBull,
            'straw_kode_batch' => $kodeBatch,
            'straw_producer' => $producer,
            'semen_code' => $semenCode,
            'is_custom_straw' => $strawMode === 'custom' || (!$bullStraw && ($rumpun || $kodeBull || $kodeBatch)),
        ];
    }

    public function show($id)
    {
        $user = auth()->user();
        $farmerColumns = $user?->can('view-farmer-private-data') ? ['*'] : ['id', 'name'];
        $cow = Cow::with([
            'farmer' => fn($q) => $q->select($farmerColumns),
            'regency',
            'district',
            'village',
            'pregnancyRecords.calf',
            'pregnancyRecords.bullStraw',
            'calves',
        ])->findOrFail($id);

        if ($user && $user->isAdminKabupaten() && $cow->regency_id != $user->regency_id) {
            return redirect()->route('cows.index')->with('error', 'Akses ditolak. Sapi ini berada di luar wilayah Kabupaten/Kota Anda.');
        }

        $operatorCanAssistIb = $user && $user->isOperator() && !$user->isAdmin() && $user->regency_id !== null;
        if (!$operatorCanAssistIb) {
            $assignmentDenial = $this->denyUnassignedCow($cow, $user);
            if ($assignmentDenial) {
                return $assignmentDenial;
            }
        }

        $straws = BullStraw::forInsemination($user);
        $ibSupplyItems = NonIbItem::query()->where('is_active', true)->where('usage_mode', 'per_ib')->orderBy('name')->get();
        $inseminators = ($user && $user->isAdminKabupaten())
            ? User::role('inseminator')->where('regency_id', $user->regency_id)->orderBy('name')->get()
            : User::role('inseminator')->orderBy('name')->get();
        $breeds = Cow::BREEDS;

        return view('cows.show', compact('cow', 'straws', 'inseminators', 'breeds', 'ibSupplyItems'));
    }

    public function edit($id)
    {
        $user = auth()->user();
        $cow = Cow::findOrFail($id);

        Gate::authorize('update', $cow);

        $farmers = ($user && $user->isAdminKabupaten())
            ? Farmer::where('regency_id', $user->regency_id)->where('is_active', true)->orderBy('name')->get()
            : Farmer::where('is_active', true)->orderBy('name')->get();

        if (!$farmers->contains('id', $cow->farmer_id) && $cow->farmer) {
            $farmers->prepend($cow->farmer);
        }

        $regencies = ($user && $user->isAdminKabupaten())
            ? Regency::where('id', $user->regency_id)->with('districts.villages')->get()
            : Regency::with('districts.villages')->orderBy('name')->get();

        $districts = ($user && $user->isAdminKabupaten())
            ? District::where('regency_id', $user->regency_id)->with('villages')->get()
            : District::with('villages')->get();

        $straws = BullStraw::forInsemination($user);
        $breeds = Cow::BREEDS;

        return view('cows.edit', compact('cow', 'farmers', 'regencies', 'districts', 'straws', 'breeds'));
    }

    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $cow = Cow::findOrFail($id);

        Gate::authorize('update', $cow);

        $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'breed' => ['required', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'farmer_id' => ['required', 'exists:farmers,id'],
            'village_id' => ['required', 'exists:villages,id'],
            'health_status' => ['sometimes', 'nullable', 'in:Sehat,Sakit'],
            'current_status' => ['prohibited'],
            'exit_reason_details' => ['prohibited'],
        ], [
            'current_status.prohibited' => 'Status sapi tidak dapat diubah dari halaman edit. Gunakan aksi Nonaktifkan Sapi pada menu titik tiga.',
            'exit_reason_details.prohibited' => 'Alasan nonaktif diisi melalui aksi Nonaktifkan Sapi pada menu titik tiga.',
        ]);

        $village = Village::with('district.regency')->findOrFail($request->village_id);
        $regencyId = $village->district->regency_id ?? null;

        if ($user && $user->isAdminKabupaten() && $regencyId != $user->regency_id) {
            return back()->with('error', 'Anda hanya dapat menempatkan sapi di wilayah Kabupaten/Kota Anda sendiri.');
        }

        $farmer = Farmer::findOrFail($request->farmer_id);
        if ($user->isAdminKabupaten() && (int) $farmer->regency_id !== $user->getScopeRegencyId()) {
            return back()->withErrors(['farmer_id' => 'Peternak harus berada di wilayah Kabupaten/Kota Anda.']);
        }

        if (!$farmer->is_active && (int) $cow->farmer_id !== (int) $farmer->id) {
            return back()->withInput()->with('error', 'Pemilik yang nonaktif tidak dapat dipilih untuk sapi baru. Aktifkan pemilik terlebih dahulu.');
        }
        $cowName = trim((string) $request->input('name', '')) ?: Cow::generateDefaultName($farmer);

        $cow->update([
            'name' => $cowName,
            'health_status' => $request->input('health_status', $cow->health_status),
            'breed' => $request->breed,
            'birth_date' => $request->birth_date,
            'farmer_id' => $farmer->id,
            'regency_id' => $regencyId,
            'district_id' => $village->district_id,
            'village_id' => $village->id,
        ]);

        return redirect()->route('cows.show', $cow->id)->with('success', 'Data sapi berhasil diperbarui.');
    }

    public function deactivate(Request $request, $id)
    {
        $cow = Cow::findOrFail($id);
        Gate::authorize('update', $cow);

        if ($cow->isExited()) {
            return back()->with('error', 'Sapi ini sudah berstatus nonaktif.');
        }

        $validated = $request->validate([
            'exit_reason' => ['required', Rule::in(Cow::EXIT_STATUSES)],
            'exit_reason_details' => [
                Rule::requiredIf($request->input('exit_reason') === 'Lainnya'),
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'exit_reason.required' => 'Alasan sapi dinonaktifkan wajib dipilih.',
            'exit_reason.in' => 'Pilih alasan nonaktif yang tersedia.',
            'exit_reason_details.required' => 'Jelaskan alasan lainnya terlebih dahulu.',
        ]);

        $cow->update([
            'current_status' => $validated['exit_reason'],
            'exit_date' => $cow->exit_date ?? Carbon::today()->toDateString(),
            'exit_reason_details' => $validated['exit_reason'] === 'Lainnya'
                ? $validated['exit_reason_details']
                : null,
        ]);

        return redirect()->route('cows.index')->with('success', 'Sapi berhasil dinonaktifkan dan dipindahkan ke bagian bawah daftar.');
    }

    public function destroy($id)
    {
        $cow = Cow::findOrFail($id);

        Gate::authorize('delete', $cow);

        return redirect()->route('cows.show', $cow->id)
            ->with('error', 'Penghapusan permanen sapi dinonaktifkan agar riwayat IB dan klaim tetap tersimpan. Gunakan aksi Nonaktifkan Sapi agar alasan tercatat.');
    }

    private function denyUnassignedCow(Cow $cow, ?User $user): ?Response
    {
        if (!$user || !$user->isOperator() || $user->isAdmin()) {
            return null;
        }

        if ($cow->pregnancyRecords()->where('operator_id', $user->id)->exists()) {
            return null;
        }

        $message = 'Anda tidak memiliki akses untuk mengelola data ternak di luar penugasan Anda.';

        return request()->expectsJson()
            ? response()->json(['message' => $message], 403)
            : redirect()->back()->with('error', $message);
    }
}
