<?php

namespace App\Http\Controllers;

use App\Models\Regency;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function create()
    {
        return response()->view('kehadiran', ['props' => [
            'tanggal' => today()->toDateString(),
            'action' => route('kehadiran.store', [], false),
            'regions' => Regency::orderBy('name')->pluck('name'),
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:150'],
            'nama' => ['required', 'string', 'max:150'],
            'kabupaten' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'string', 'regex:/^[0-9]{18}$/'],
            'tanda_tangan' => ['required', 'string', 'max:100000'],
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'nama_kegiatan.max' => 'Nama kegiatan maksimal 150 karakter.',
            'nip.regex' => 'NIP harus terdiri dari 18 angka.',
            'tanda_tangan.max' => 'Tanda tangan terlalu panjang. Hapus dan ulangi.',
        ]);

        $strokes = json_decode($data['tanda_tangan'], false, 5);
        if (! $this->validSignature($strokes)) {
            throw ValidationException::withMessages(['tanda_tangan' => 'Silakan bubuhkan tanda tangan Anda.']);
        }

        $now = now();
        $data['nama_kegiatan'] = str($data['nama_kegiatan'])->squish()->toString();
        $data['tanda_tangan'] = Crypt::encryptString(json_encode($strokes));
        try {
            DB::table('attendances')->insert($data + [
                'tanggal' => $now->toDateString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nip' => 'NIP ini sudah terdaftar untuk kegiatan ini hari ini.']);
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
        $rows = DB::table('attendances')->where('tanggal', $tanggal)->orderBy('id')
            ->get(['id', 'nama_kegiatan', 'nama', 'kabupaten', 'nip', 'tanda_tangan']);
        foreach ($rows as $row) {
            $row->strokes = json_decode(Crypt::decryptString($row->tanda_tangan));
            unset($row->tanda_tangan);
        }

        return response()->view('kehadiran', ['props' => compact('tanggal', 'rows')])
            ->header('Cache-Control', 'private, no-store');
    }
}
