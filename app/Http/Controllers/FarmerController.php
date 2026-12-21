<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Farmer;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Regency;
use App\Models\District;
use App\Models\Village;

/**
 * Controller Manajemen Data Pemilik Sapi (Peternak)
 * SiTernak-OK — NIK KTP bersifat opsional (nullable) dengan filter Tanpa NIK.
 */
class FarmerController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $canViewPrivateData = $user?->can('view-farmer-private-data') ?? false;
        $search = $request->query('search');
        $nikStatus = $request->query('nik_status');
        $regencyId = $request->query('regency_id');

        if ($user && $user->isAdminKabupaten()) {
            $regencyId = $user->regency_id;
        }

        $query = Farmer::query()->with(['regency', 'district', 'village', 'cows']);
        if (!$canViewPrivateData) {
            $query->select(['id', 'name', 'is_active', 'regency_id', 'district_id', 'village_id', 'created_at']);
        }

        if ($user && $user->isAdminKabupaten()) {
            $query->where('regency_id', $user->regency_id);
        } elseif ($regencyId) {
            $query->where('regency_id', $regencyId);
        }

        if ($search) {
            $query->where(function ($q) use ($search, $canViewPrivateData) {
                $q->where('name', 'LIKE', "%{$search}%");
                if ($canViewPrivateData) {
                    $q->orWhere('nik', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                }
            });
        }

        if ($nikStatus === 'without_nik') {
            $query->where(function ($q) {
                $q->whereNull('nik')->orWhere('nik', '');
            });
        } elseif ($nikStatus === 'with_nik') {
            $query->whereNotNull('nik')->where('nik', '!=', '');
        }

        $baseStatQuery = Farmer::query();
        if ($user && $user->isAdminKabupaten()) {
            $baseStatQuery->where('regency_id', $user->regency_id);
        } elseif ($regencyId) {
            $baseStatQuery->where('regency_id', $regencyId);
        }

        $totalFarmersCount = (clone $baseStatQuery)->count();
        $withoutNikCount = (clone $baseStatQuery)->where(fn($q) => $q->whereNull('nik')->orWhere('nik', ''))->count();
        $withNikCount = $totalFarmersCount - $withoutNikCount;

        $farmers = $query->latest()->paginate(12)->withQueryString();

        $regencies = ($user && $user->isAdminKabupaten())
            ? Regency::where('id', $user->regency_id)->with('districts.villages')->get()
            : Regency::with('districts.villages')->orderBy('name')->get();

        $districts = ($user && $user->isAdminKabupaten())
            ? District::where('regency_id', $user->regency_id)->with('villages')->get()
            : District::with('villages')->get();

        return view('farmers.index', compact(
            'farmers',
            'regencies',
            'districts',
            'search',
            'nikStatus',
            'regencyId',
            'totalFarmersCount',
            'withoutNikCount',
            'withNikCount',
            'canViewPrivateData'
        ));
    }

    public function searchJson(Request $request)
    {
        $user = auth()->user();
        $filters = $request->validate([
            'q' => 'required|string|min:2|max:100',
            'regency_id' => 'nullable|integer|exists:regencies,id',
        ]);
        $search = $filters['q'];

        $query = Farmer::where('is_active', true)->where(function ($query) use ($search, $user) {
            $query->where('name', 'LIKE', "%{$search}%");
            if ($user->isAdmin()) {
                $query->orWhere('nik', 'LIKE', "%{$search}%");
            }
        });

        if ($user && $user->isAdminKabupaten()) {
            $query->where('regency_id', $user->regency_id);
        }

        if (!empty($filters['regency_id'])) {
            $query->where('regency_id', $filters['regency_id']);
        }

        $farmers = $query->orderBy('name')->limit(15)->get($user->isAdmin()
            ? ['id', 'nik', 'name', 'phone']
            : ['id', 'name']);

        return response()->json($farmers);
    }

    public function searchForInsemination(Request $request)
    {
        $filters = $request->validate([
            'q' => 'required_without:farmer_id|nullable|string|min:2|max:100',
            'farmer_id' => 'nullable|integer|min:1',
            'regency_id' => 'nullable|integer|exists:regencies,id',
        ]);
        $user = $request->user();
        $term = $filters['q'] ?? null;
        $farmerId = $filters['farmer_id'] ?? null;

        $scopeCows = function (Builder $query) use ($user): void {
            if ($user->isAdminKabupaten() || ($user->isOperator() && !$user->regency_id)) {
                $query->forOperator($user);
            }
        };

        $farmers = Farmer::query()->select('id', 'name', 'village_id')->where('is_active', true)
            ->with('village:id,name')->withCount('cows');
        if ($user->isAdminKabupaten()) {
            $farmers->where('regency_id', $user->regency_id);
        }

        if (!empty($filters['regency_id'])) {
            $farmers->where('regency_id', $filters['regency_id']);
        }

        if ($farmerId) {
            $farmers->whereKey($farmerId);
        } else {
            $farmers->where(function (Builder $query) use ($term, $scopeCows): void {
                $query->where('name', 'LIKE', "%{$term}%")
                    ->orWhereHas('cows', function (Builder $cows) use ($term, $scopeCows): void {
                        $scopeCows($cows);
                        $cows->where(function (Builder $match) use ($term): void {
                            $match->where('cow_nik', 'LIKE', "%{$term}%")->orWhere('name', 'LIKE', "%{$term}%");
                        });
                    });
            });
        }

        $matches = $farmers->with(['cows' => function ($cows) use ($term, $scopeCows): void {
            $scopeCows($cows->getQuery());
            $cows->select('id', 'farmer_id', 'cow_nik', 'name', 'current_status')
                ->with('latestPregnancy:pregnancy_records.id,pregnancy_records.cow_id,pregnancy_records.status');
            if ($term !== null) {
                $cows->orderByRaw('CASE WHEN cow_nik LIKE ? OR name LIKE ? THEN 0 ELSE 1 END', ["%{$term}%", "%{$term}%"]);
            }
            $cows->orderBy('name')->limit(8);
        }])->orderBy('name')->limit(12)->get();

        return response()->json($matches->map(fn (Farmer $farmer) => [
            'id' => $farmer->id,
            'name' => $farmer->name,
            'village' => $farmer->village?->name,
            'cows_count' => $farmer->cows_count,
            'cows' => $farmer->cows->map(fn ($cow) => [
                'id' => $cow->id,
                'nik' => $cow->cow_nik,
                'name' => $cow->name ?: $cow->cow_nik,
                'status' => $cow->current_status,
                'can_receive_next_ib' => $cow->canReceiveNextIb(),
            ]),
        ]));
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        $nik = trim((string) $request->input('nik', ''));
        $request->merge(['nik' => $nik !== '' ? $nik : null]);

        $request->validate([
            'nik' => ['nullable', 'digits:16', 'unique:farmers,nik'],
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
            'village_id' => 'required|exists:villages,id',
            'address' => 'nullable|string',
        ]);

        $village = Village::with('district.regency')->findOrFail($request->village_id);
        $farmerRegencyId = $village->district->regency_id ?? null;

        if ($user && $user->isAdminKabupaten() && $farmerRegencyId != $user->regency_id) {
            return back()->with('error', 'Anda hanya dapat mendaftarkan peternak pada wilayah Kabupaten/Kota Anda sendiri.');
        }

        Farmer::create([
            'nik' => $request->nik,
            'name' => trim($request->name),
            'phone' => $request->phone,
            'address' => $request->address,
            'regency_id' => $farmerRegencyId,
            'district_id' => $village->district_id,
            'village_id' => $village->id,
            'is_active' => true,
        ]);

        return back()->with('success', 'Data Pemilik Sapi (Peternak) berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $farmer = Farmer::findOrFail($id);

        if ($user && $user->isAdminKabupaten() && $farmer->regency_id != $user->regency_id) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah data peternak dari wilayah lain.');
        }

        $nik = trim((string) $request->input('nik', ''));
        $request->merge(['nik' => $nik !== '' ? $nik : null]);

        $request->validate([
            'nik' => ['nullable', 'digits:16', 'unique:farmers,nik,' . $id],
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
            'village_id' => 'required|exists:villages,id',
            'address' => 'nullable|string',
        ]);

        $village = Village::with('district.regency')->findOrFail($request->village_id);
        $farmerRegencyId = $village->district->regency_id ?? null;

        if ($user && $user->isAdminKabupaten() && $farmerRegencyId != $user->regency_id) {
            return back()->with('error', 'Anda hanya dapat memindahkan peternak pada wilayah Kabupaten/Kota Anda sendiri.');
        }

        $farmer->update([
            'nik' => $request->nik,
            'name' => trim($request->name),
            'phone' => $request->phone,
            'address' => $request->address,
            'regency_id' => $farmerRegencyId,
            'district_id' => $village->district_id,
            'village_id' => $village->id,
        ]);

        return back()->with('success', 'Data Pemilik Sapi (Peternak) berhasil diperbarui.');
    }

    public function toggleStatus($id)
    {
        abort_unless(auth()->user()?->can('manage-farmers'), 403);

        $user = auth()->user();
        $farmer = Farmer::findOrFail($id);

        if ($user && $user->isAdminKabupaten() && $farmer->regency_id != $user->regency_id) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah status peternak dari wilayah lain.');
        }

        $farmer->update(['is_active' => !$farmer->is_active]);

        return back()->with('success', $farmer->is_active
            ? 'Pemilik berhasil diaktifkan kembali.'
            : 'Pemilik berhasil dinonaktifkan. Data dan riwayat sapi tetap tersimpan.');
    }
}
