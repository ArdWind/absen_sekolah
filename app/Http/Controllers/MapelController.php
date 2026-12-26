<?php

namespace App\Http\Controllers;

use App\Models\Mapel;
use App\Models\MasterUser;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MapelController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $query = Mapel::with('guru')->orderBy('jenis')->orderBy('kode_mapel');

        if ($q = trim((string) $request->get('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('kode_mapel', 'like', "%{$q}%")
                    ->orWhere('nama_mapel', 'like', "%{$q}%")
                    ->orWhere('jenis', 'like', "%{$q}%")
                    ->orWhere('jurusan', 'like', "%{$q}%")
                    ->orWhereHas('guru', fn ($g) => $g->where('nama_lengkap', 'like', "%{$q}%"));
            });
        }

        $mapelList = $query->paginate(10)->withQueryString();

        $guruList = MasterUser::whereHas('userGroup', fn ($g) => $g->whereIn(DB::raw('LOWER(user_group)'), ['guru', 'wali kelas']))
            ->orderBy('nama_lengkap')
            ->get();

        return view('mapel.index', compact('mapelList', 'guruList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_mapel' => ['required', 'string', 'max:32', Rule::unique('mapels', 'kode_mapel')],
            'jenis' => ['required', 'in:Produktif,Umum'],
            'nama_mapel' => ['required', 'string', 'max:150'],
            'jurusan' => ['nullable', 'string', 'max:64'],
            'guru_uid' => ['nullable', 'exists:master_users,uid'],
        ]);

        $mapel = Mapel::create([
            'kode_mapel' => strtoupper(trim($data['kode_mapel'])),
            'jenis' => $data['jenis'],
            'nama_mapel' => trim($data['nama_mapel']),
            'jurusan' => $data['jenis'] === 'Produktif' ? ($data['jurusan'] ?: null) : null,
            'guru_uid' => $data['guru_uid'] ?: null,
        ]);

        self::logAudit('CREATE_MAPEL', "Menambahkan mapel {$mapel->kode_mapel} - {$mapel->nama_mapel}.");

        return back()->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, Mapel $mapel): RedirectResponse
    {
        $data = $request->validate([
            'kode_mapel' => ['required', 'string', 'max:32', Rule::unique('mapels', 'kode_mapel')->ignore($mapel->uid, 'uid')],
            'jenis' => ['required', 'in:Produktif,Umum'],
            'nama_mapel' => ['required', 'string', 'max:150'],
            'jurusan' => ['nullable', 'string', 'max:64'],
            'guru_uid' => ['nullable', 'exists:master_users,uid'],
        ]);

        $mapel->update([
            'kode_mapel' => strtoupper(trim($data['kode_mapel'])),
            'jenis' => $data['jenis'],
            'nama_mapel' => trim($data['nama_mapel']),
            'jurusan' => $data['jenis'] === 'Produktif' ? ($data['jurusan'] ?: null) : null,
            'guru_uid' => $data['guru_uid'] ?: null,
        ]);

        self::logAudit('UPDATE_MAPEL', "Memperbarui mapel {$mapel->kode_mapel} - {$mapel->nama_mapel}.");

        return back()->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Mapel $mapel): RedirectResponse
    {
        $label = "{$mapel->kode_mapel} - {$mapel->nama_mapel}";
        $mapel->delete();

        self::logAudit('DELETE_MAPEL', "Menghapus mapel {$label}.");

        return back()->with('success', 'Mata pelajaran berhasil dihapus.');
    }
}
