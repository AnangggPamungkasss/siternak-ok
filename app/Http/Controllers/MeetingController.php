<?php

namespace App\Http\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MeetingController extends Controller
{
    public function index()
    {
        $meetings = DB::table('meetings')->select('meetings.*')
            ->selectSub(DB::table('attendances')->selectRaw('count(*)')
                ->whereColumn('attendances.tanggal', 'meetings.tanggal')
                ->whereColumn('attendances.nama_kegiatan', 'meetings.nama_kegiatan'), 'jumlah')
            ->orderByDesc('utama')->orderByDesc('tanggal')->orderByDesc('id')->get();

        foreach ($meetings as $meeting) {
            $meeting->link = route('kehadiran.create', ['rapat' => $meeting->token]);
            $meeting->rekap = route('kehadiran.index', ['tanggal' => $meeting->tanggal, 'rapat' => $meeting->token]);
        }

        return view('rapat', ['props' => [
            'meetings' => $meetings, 'today' => today()->toDateString(),
            'action' => route('rapat.index', [], false), 'recap' => route('kehadiran.index'),
        ]]);
    }

    public function save(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:150'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'dibuka' => ['required', 'boolean'],
            'utama' => ['required', 'boolean'],
            'tampilkan_tanggal_ttd' => ['sometimes', 'boolean'],
            'tampilkan_jam_ttd' => ['sometimes', 'boolean'],
        ]);
        $data['nama_kegiatan'] = Str::squish($data['nama_kegiatan']);
        $data['updated_at'] = now();
        try {
            DB::transaction(function () use ($data, $id) {
                $primary = DB::table('meetings')->where('utama', true)->lockForUpdate()->first();
                $meeting = $id ? DB::table('meetings')->where('id', $id)->lockForUpdate()->first() : null;
                abort_if($id !== null && ! $meeting, 404);
                if ($meeting && ($meeting->tanggal !== $data['tanggal'] || $meeting->nama_kegiatan !== $data['nama_kegiatan'])
                    && DB::table('attendances')->where('tanggal', $meeting->tanggal)
                        ->where('nama_kegiatan', $meeting->nama_kegiatan)->exists()) {
                    throw ValidationException::withMessages(['nama_kegiatan' => 'Nama dan tanggal terkunci setelah ada peserta.']);
                }

                // Only the default meeting has a non-null marker in the unique column.
                if ($data['utama'] && $primary && $primary->id !== $id) {
                    DB::table('meetings')->where('id', $primary->id)->update(['utama' => null]);
                }
                $data['utama'] = ($data['utama'] || ($meeting && $meeting->utama)) ? true : null;
                if ($meeting) {
                    DB::table('meetings')->where('id', $id)->update($data);
                } else {
                    DB::table('meetings')->insert($data + ['token' => Str::uuid(), 'created_at' => now()]);
                }
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nama_kegiatan' => 'Kegiatan dengan nama dan tanggal ini sudah ada.']);
        }

        return response()->noContent();
    }
}
