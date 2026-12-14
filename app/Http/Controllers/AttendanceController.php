<?php

namespace App\Http\Controllers;

use App\Models\Regency;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function create(Request $request)
    {
        $query = DB::table('meetings');
        if ($request->has('rapat')) {
            $query->where('token', $request->string('rapat')->toString());
        } elseif ($request->filled('kegiatan')) {
            $query->where('nama_kegiatan', $request->string('kegiatan')->squish()->toString())->orderByDesc('tanggal');
        } else {
            $query->where('utama', true);
        }
        $meeting = $query->firstOrFail();

        return response()->view('kehadiran', ['props' => [
            'tanggal' => $meeting->tanggal,
            'activity' => $meeting->nama_kegiatan,
            'location' => $meeting->lokasi,
            'token' => $meeting->token,
            'open' => (bool) $meeting->dibuka,
            'action' => route('kehadiran.store', [], false),
            'regions' => Regency::orderBy('name')->pluck('name'),
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'rapat' => ['required', 'uuid'],
            'nama' => ['required', 'string', 'max:150'],
            'kabupaten' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'string', 'regex:/^[0-9]{18}$/'],
            'tanda_tangan' => ['required', 'string', 'max:100000'],
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'nip.regex' => 'NIP harus terdiri dari 18 angka.',
            'tanda_tangan.max' => 'Tanda tangan terlalu panjang. Hapus dan ulangi.',
        ]);

        $strokes = json_decode($data['tanda_tangan'], false, 5);
        if (! $this->validSignature($strokes)) {
            throw ValidationException::withMessages(['tanda_tangan' => 'Silakan bubuhkan tanda tangan Anda.']);
        }

        $now = now();
        $data['tanda_tangan'] = Crypt::encryptString(json_encode($strokes));
        try {
            DB::transaction(function () use ($data, $now) {
                $meeting = DB::table('meetings')->where('token', $data['rapat'])->lockForUpdate()->first();
                if (! $meeting || ! $meeting->dibuka) {
                    throw ValidationException::withMessages(['rapat' => 'Daftar hadir tidak tersedia atau sudah ditutup.']);
                }
                unset($data['rapat']);
                DB::table('attendances')->insert($data + [
                    'tanggal' => $meeting->tanggal,
                    'nama_kegiatan' => $meeting->nama_kegiatan,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nip' => 'NIP ini sudah terdaftar untuk kegiatan ini.']);
        }

        return response()->json(['tanggal' => $now->toDateString()], 201);
    }

    // Each stroke contains integer coordinate pairs on the 900 × 360 canvas.
    private function validSignature(mixed $strokes): bool
    {
        if (! is_array($strokes) || count($strokes) > 100) {
            return false;
        }

        $hasLine = false;
        foreach ($strokes as $stroke) {
            if (! is_array($stroke) || ! $stroke) {
                return false;
            }
            foreach ($stroke as $point) {
                if (! is_array($point) || count($point) !== 2
                    || ! is_int($point[0]) || ! is_int($point[1])
                    || $point[0] < 0 || $point[0] > 900 || $point[1] < 0 || $point[1] > 360) {
                    return false;
                }
                if ($point !== $stroke[0]) {
                    $hasLine = true;
                }
            }
        }

        return $hasLine;
    }

    public function index(Request $request)
    {
        $validated = $request->validate(['tanggal' => ['sometimes', 'date_format:Y-m-d']]);
        $tanggal = $validated['tanggal'] ?? today()->toDateString();
        $query = DB::table('attendances as a')
            ->leftJoin('meetings as m', function ($join) {
                $join->on('m.tanggal', '=', 'a.tanggal')
                    ->on('m.nama_kegiatan', '=', 'a.nama_kegiatan');
            })
            ->where('a.tanggal', $tanggal);
        $activity = null;
        if ($request->filled('rapat')) {
            $meeting = DB::table('meetings')->where('tanggal', $tanggal)
                ->where('token', $request->string('rapat')->toString())->firstOrFail();
            $activity = $meeting->nama_kegiatan;
            $query->where('m.id', $meeting->id);
        }
        $rows = $query->orderBy('a.id')->get([
            'a.id', 'a.nama_kegiatan', 'a.nama', 'a.kabupaten', 'a.nip', 'a.tanda_tangan', 'a.created_at',
            'm.tampilkan_tanggal_ttd', 'm.tampilkan_jam_ttd',
        ]);
        foreach ($rows as $row) {
            $row->strokes = json_decode(Crypt::decryptString($row->tanda_tangan));
            $signed = $row->created_at ? Carbon::parse($row->created_at) : null;
            $row->waktu_ttd = implode(' ', array_filter([
                ($row->tampilkan_tanggal_ttd ?? true) ? $signed?->format('d/m/Y') : null,
                ($row->tampilkan_jam_ttd ?? true) && $signed ? $signed->format('H:i').' WITA' : null,
            ]));
            unset($row->tanda_tangan, $row->created_at, $row->tampilkan_tanggal_ttd, $row->tampilkan_jam_ttd);
        }

        if ($request->expectsJson()) {
            return response()->json(['rows' => $rows])->header('Cache-Control', 'private, no-store');
        }

        if (isset($meeting)) {
            return response()->view('reports.attendance', compact('meeting', 'rows'))
                ->header('Cache-Control', 'private, no-store');
        }

        return response()->view('kehadiran', ['props' => compact('tanggal', 'rows', 'activity')])
            ->header('Cache-Control', 'private, no-store');
    }
}
