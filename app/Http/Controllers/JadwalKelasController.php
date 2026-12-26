<?php

namespace App\Http\Controllers;

use App\Models\JadwalKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalKelasController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $kelasList = Kelas::orderBy('jurusan')->orderBy('nama_kelas')->get();
        $selectedKelasUid = $request->get('kelas_uid', $kelasList->first()?->uid ?? '');
        $selectedHari = $request->get('hari', '');

        $query = JadwalKelas::with(['kelas', 'mapel.guru'])
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai');

        if ($selectedKelasUid) {
            $query->where('kelas_uid', $selectedKelasUid);
        }
        if ($selectedHari) {
            $query->where('hari', $selectedHari);
        }
        if ($q = trim((string) $request->get('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('jam_ke', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhere('tipe', 'like', "%{$q}%")
                    ->orWhereHas('mapel', fn ($m) => $m->where('nama_mapel', 'like', "%{$q}%")->orWhere('kode_mapel', 'like', "%{$q}%"));
            });
        }

        $jadwalList = $query->paginate(10)->withQueryString();
        $mapelList = Mapel::with('guru')->orderBy('jenis')->orderBy('nama_mapel')->get();

        return view('jadwal.index', [
            'jadwalList' => $jadwalList,
            'kelasList' => $kelasList,
            'mapelList' => $mapelList,
            'selectedKelasUid' => $selectedKelasUid,
            'selectedHari' => $selectedHari,
            'hariList' => JadwalKelas::HARI_LIST,
            'tipeList' => JadwalKelas::TIPE_LIST,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_uid' => ['required', 'exists:kelas,uid'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_ke' => ['nullable', 'string', 'max:20'],
            'jam_mulai' => ['required'],
            'jam_selesai' => ['required'],
            'tipe' => ['required', 'in:Pelajaran,Istirahat,Pembiasaan'],
            'mapel_uid' => ['nullable', 'exists:mapels,uid'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        if ($data['tipe'] === 'Pelajaran' && empty($data['mapel_uid'])) {
            return back()->withErrors(['mapel_uid' => 'Pilih mata pelajaran untuk sesi Pelajaran.'])->withInput();
        }

        $jadwal = JadwalKelas::create([
            'kelas_uid' => $data['kelas_uid'],
            'hari' => $data['hari'],
            'jam_ke' => $data['jam_ke'] ?: null,
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'tipe' => $data['tipe'],
            'mapel_uid' => $data['tipe'] === 'Pelajaran' ? $data['mapel_uid'] : null,
            'keterangan' => $data['keterangan'] ?: ($data['tipe'] !== 'Pelajaran' ? $data['tipe'] : null),
        ]);

        $kelas = $jadwal->kelas;
        self::logAudit('CREATE_JADWAL', "Menambahkan jadwal {$kelas?->nama_kelas} {$kelas?->jurusan} ({$jadwal->hari} {$jadwal->jam_mulai}-{$jadwal->jam_selesai}).");

        return back()->with('success', 'Jadwal kelas berhasil ditambahkan.');
    }

    public function update(Request $request, JadwalKelas $jadwalKelas): RedirectResponse
    {
        $data = $request->validate([
            'kelas_uid' => ['required', 'exists:kelas,uid'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_ke' => ['nullable', 'string', 'max:20'],
            'jam_mulai' => ['required'],
            'jam_selesai' => ['required'],
            'tipe' => ['required', 'in:Pelajaran,Istirahat,Pembiasaan'],
            'mapel_uid' => ['nullable', 'exists:mapels,uid'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        if ($data['tipe'] === 'Pelajaran' && empty($data['mapel_uid'])) {
            return back()->withErrors(['mapel_uid' => 'Pilih mata pelajaran untuk sesi Pelajaran.'])->withInput();
        }

        $jadwalKelas->update([
            'kelas_uid' => $data['kelas_uid'],
            'hari' => $data['hari'],
            'jam_ke' => $data['jam_ke'] ?: null,
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'tipe' => $data['tipe'],
            'mapel_uid' => $data['tipe'] === 'Pelajaran' ? $data['mapel_uid'] : null,
            'keterangan' => $data['keterangan'] ?: ($data['tipe'] !== 'Pelajaran' ? $data['tipe'] : null),
        ]);

        self::logAudit('UPDATE_JADWAL', "Memperbarui jadwal kelas ({$jadwalKelas->hari} {$jadwalKelas->jam_mulai}-{$jadwalKelas->jam_selesai}).");

        return back()->with('success', 'Jadwal kelas berhasil diperbarui.');
    }

    public function destroy(JadwalKelas $jadwalKelas): RedirectResponse
    {
        $info = "{$jadwalKelas->hari} {$jadwalKelas->jam_mulai}-{$jadwalKelas->jam_selesai}";
        $jadwalKelas->delete();

        self::logAudit('DELETE_JADWAL', "Menghapus jadwal kelas ({$info}).");

        return back()->with('success', 'Jadwal kelas berhasil dihapus.');
    }
}
