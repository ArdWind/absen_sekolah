<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MasterUser;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MapelController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $query = Mapel::with(['jadwals.picGuru', 'jadwals.kelas'])->orderBy('nama_mapel');

        if ($q = trim((string) $request->get('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_mapel', 'like', "%{$q}%")
                    ->orWhere('jenis', 'like', "%{$q}%")
                    ->orWhereHas('jadwals', function ($j) use ($q) {
                        $j->where('hari', 'like', "%{$q}%")
                            ->orWhereHas('picGuru', fn ($g) => $g->where('nama_lengkap', 'like', "%{$q}%"))
                            ->orWhereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$q}%")->orWhere('jurusan', 'like', "%{$q}%"));
                    });
            });
        }

        $mapelList = $query->paginate(10)->withQueryString();

        $guruList = MasterUser::whereHas('userGroup', fn ($g) => $g->where(DB::raw('LOWER(user_group)'), 'guru'))
            ->orderBy('nama_lengkap')
            ->get();

        $kelasList = Kelas::orderBy('nama_kelas')->orderBy('jurusan')->get();

        return view('mapel.index', compact('mapelList', 'guruList', 'kelasList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', 'in:Produktif,Umum'],
            'nama_mapel' => ['required', 'string', 'max:150'],
            'schedules' => ['required', 'array', 'min:1'],
            'schedules.*.pic_guru_uid' => ['required', 'exists:master_users,uid'],
            'schedules.*.hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'schedules.*.jam_mulai' => ['required'],
            'schedules.*.jam_selesai' => ['required'],
            'schedules.*.kelas_uid' => ['required', 'exists:kelas,uid'],
        ]);

        $schedules = collect($data['schedules'])->map(fn ($s) => [
            ...$s,
            'kelas_uids' => [$s['kelas_uid']],
        ])->all();

        $mapel = Mapel::create([
            'jenis' => $data['jenis'],
            'nama_mapel' => $data['nama_mapel'],
        ]);

        $mapel->syncJadwals($schedules);

        self::logAudit('CREATE_MAPEL', "Menambahkan mapel {$mapel->nama_mapel} dengan ".count($data['schedules']).' jadwal.');

        return back()->with('success', 'Jadwal mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, Mapel $mapel): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', 'in:Produktif,Umum'],
            'nama_mapel' => ['required', 'string', 'max:150'],
            'schedules' => ['required', 'array', 'min:1'],
            'schedules.*.pic_guru_uid' => ['required', 'exists:master_users,uid'],
            'schedules.*.hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'schedules.*.jam_mulai' => ['required'],
            'schedules.*.jam_selesai' => ['required'],
            'schedules.*.kelas_uid' => ['required', 'exists:kelas,uid'],
        ]);

        $schedules = collect($data['schedules'])->map(fn ($s) => [
            ...$s,
            'kelas_uids' => [$s['kelas_uid']],
        ])->all();

        $mapel->update([
            'jenis' => $data['jenis'],
            'nama_mapel' => $data['nama_mapel'],
        ]);

        $mapel->syncJadwals($schedules);

        self::logAudit('UPDATE_MAPEL', "Memperbarui mapel {$mapel->nama_mapel} (".count($data['schedules']).' jadwal).');

        return back()->with('success', 'Jadwal mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Mapel $mapel): RedirectResponse
    {
        $name = $mapel->nama_mapel;
        $mapel->syncJadwals([]);
        $mapel->delete();

        self::logAudit('DELETE_MAPEL', "Menghapus mapel {$name}");

        return back()->with('success', 'Jadwal mata pelajaran berhasil dihapus.');
    }
}
