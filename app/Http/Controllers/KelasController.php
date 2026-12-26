<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelasController extends Controller
{
    use LogsActivity;

    public function index(\Illuminate\Http\Request $request): View
    {
        $query = Kelas::withCount('users')->orderBy('nama_kelas')->orderBy('jurusan');

        if ($q = trim((string) $request->get('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_kelas', 'like', "%{$q}%")
                    ->orWhere('jurusan', 'like', "%{$q}%")
                    ->orWhere('wali_kelas', 'like', "%{$q}%");
            });
        }

        $kelasList = $query->paginate(10)->withQueryString();

        return view('kelas.index', compact('kelasList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:30'],
            'jurusan' => ['required', 'string', 'max:50'],
            'wali_kelas' => ['nullable', 'string', 'max:100'],
            'jam_masuk_batas' => ['required'],
            'jam_pulang_mulai' => ['required'],
        ]);

        $kelas = Kelas::create($data);
        self::logAudit('CREATE_KELAS', "Menambahkan kelas {$kelas->nama_kelas} {$kelas->jurusan}");

        return back()->with('success', 'Data kelas berhasil ditambahkan.');
    }

    public function update(Request $request, Kelas $kela): RedirectResponse
    {
        $data = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:30'],
            'jurusan' => ['required', 'string', 'max:50'],
            'wali_kelas' => ['nullable', 'string', 'max:100'],
            'jam_masuk_batas' => ['required'],
            'jam_pulang_mulai' => ['required'],
        ]);

        $kela->update($data);
        self::logAudit('UPDATE_KELAS', "Memperbarui kelas {$kela->nama_kelas} {$kela->jurusan}");

        return back()->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kela): RedirectResponse
    {
        if ($kela->users()->exists()) {
            return back()->withErrors(['kelas' => 'Kelas masih memiliki siswa/user terdaftar.']);
        }

        $label = "{$kela->nama_kelas} {$kela->jurusan}";
        $kela->delete();
        self::logAudit('DELETE_KELAS', "Menghapus kelas {$label}");

        return back()->with('success', 'Data kelas berhasil dihapus.');
    }
}
