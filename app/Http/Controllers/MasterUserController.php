<?php

namespace App\Http\Controllers;

use App\Models\FaceEmbedding;
use App\Models\Kelas;
use App\Models\MasterUser;
use App\Models\UserGroup;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterUserController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $authUser = $request->user();
        $isAdmin = $authUser->isAdmin();

        $allowedTabs = $isAdmin ? ['semua', 'siswa', 'karyawan', 'sistem'] : ['semua', 'siswa', 'karyawan'];
        $activeTab = $request->get('tab', 'siswa');
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'siswa';
        }

        $query = MasterUser::with(['userGroup', 'kelas'])->orderBy('nama_lengkap');

        // Filter by tab category
        if ($activeTab === 'semua') {
            if (! $isAdmin) {
                $query->whereHas('userGroup', fn ($g) => $g->where('is_admin_group', false)->where('is_device_group', false));
            }
        } elseif ($activeTab === 'sistem') {
            $query->whereHas('userGroup', fn ($g) => $g->where('is_admin_group', true)->orWhere('is_device_group', true));
        } elseif ($activeTab === 'siswa') {
            $query->whereHas('userGroup', fn ($g) => $g->whereIn(\DB::raw('LOWER(user_group)'), ['murid', 'siswa']));
            if ($authUser->isWaliKelasScope()) {
                $query->where('kelas_uid', $authUser->kelas_uid);
            }
        } else {
            // Karyawan: non-admin, non-device, non-murid/siswa
            $query->whereHas('userGroup', function ($g) {
                $g->where('is_admin_group', false)
                    ->where('is_device_group', false)
                    ->whereNotIn(\DB::raw('LOWER(user_group)'), ['murid', 'siswa']);
            });

            // Guru / Wali Kelas only sees themselves in Karyawan tab
            $groupLower = strtolower((string) ($authUser->userGroup?->user_group ?? ''));
            if (str_contains($groupLower, 'guru') || str_contains($groupLower, 'wali')) {
                $query->where('nomer_induk', $authUser->nomer_induk);
            }
        }

        if ($search = trim((string) $request->get('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nomer_induk', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('id_qr', 'like', "%{$search}%")
                    ->orWhere('id_emoney', 'like', "%{$search}%")
                    ->orWhere('notif_mail', 'like', "%{$search}%")
                    ->orWhereHas('userGroup', fn ($g) => $g->where('user_group', 'like', "%{$search}%"))
                    ->orWhereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$search}%")->orWhere('jurusan', 'like', "%{$search}%"));
            });
        }

        if ($groupUid = $request->get('user_group_uid')) {
            $query->where('user_group_uid', $groupUid);
        }

        if ($kelasUid = $request->get('kelas_uid')) {
            $query->where('kelas_uid', $kelasUid);
        }

        $users = $query->paginate(10)->withQueryString();
        $groups = UserGroup::orderBy('user_group')->get();
        $kelasList = Kelas::orderBy('nama_kelas')->get();

        return view('master_user.index', compact(
            'users',
            'groups',
            'kelasList',
            'activeTab',
            'allowedTabs'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_group_uid' => ['required', 'exists:user_groups,uid'],
            'kelas_uid' => ['nullable', 'exists:kelas,uid'],
            'nomer_induk' => ['required', 'string', 'max:50', Rule::unique('master_users', 'nomer_induk')->where('is_delete', false)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'password' => ['required', 'string', 'min:4'],
            'notif_mail' => ['nullable', 'email', 'max:150'],
            'notif_wa' => ['nullable', 'string', 'max:30'],
            'id_emoney' => ['nullable', 'string', 'max:100', Rule::unique('master_users', 'id_emoney')->where('is_delete', false)],
        ]);

        $user = MasterUser::create([
            'user_group_uid' => $data['user_group_uid'],
            'kelas_uid' => $data['kelas_uid'] ?? null,
            'nomer_induk' => $data['nomer_induk'],
            'nama_lengkap' => $data['nama_lengkap'],
            'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
            'password' => Hash::make($data['password']),
            'id_qr' => 'QR-'.strtoupper(Str::random(10)),
            'id_emoney' => ! empty($data['id_emoney']) ? strtoupper(trim($data['id_emoney'])) : null,
            'notif_mail' => $data['notif_mail'] ?? null,
            'notif_wa' => $data['notif_wa'] ?? null,
        ]);

        self::logAudit('CREATE_USER', "Menambahkan user {$user->nama_lengkap} ({$user->nomer_induk})");

        return back()->with('success', 'User berhasil ditambahkan dengan QR ID otomatis.');
    }

    public function update(Request $request, MasterUser $masterUser): RedirectResponse
    {
        $data = $request->validate([
            'user_group_uid' => ['required', 'exists:user_groups,uid'],
            'kelas_uid' => ['nullable', 'exists:kelas,uid'],
            'nomer_induk' => ['required', 'string', 'max:50', Rule::unique('master_users', 'nomer_induk')->ignore($masterUser->uid, 'uid')->where('is_delete', false)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'password' => ['nullable', 'string', 'min:4'],
            'notif_mail' => ['nullable', 'email', 'max:150'],
            'notif_wa' => ['nullable', 'string', 'max:30'],
            'id_emoney' => ['nullable', 'string', 'max:100', Rule::unique('master_users', 'id_emoney')->ignore($masterUser->uid, 'uid')->where('is_delete', false)],
        ]);

        $updateData = [
            'user_group_uid' => $data['user_group_uid'],
            'kelas_uid' => $data['kelas_uid'] ?? null,
            'nomer_induk' => $data['nomer_induk'],
            'nama_lengkap' => $data['nama_lengkap'],
            'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
            'id_emoney' => ! empty($data['id_emoney']) ? strtoupper(trim($data['id_emoney'])) : null,
            'notif_mail' => $data['notif_mail'] ?? null,
            'notif_wa' => $data['notif_wa'] ?? null,
        ];

        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $masterUser->update($updateData);

        self::logAudit('UPDATE_USER', "Memperbarui user {$masterUser->nama_lengkap} ({$masterUser->nomer_induk})");

        return back()->with('success', 'Data user berhasil diperbarui.');
    }

    public function resetFace(MasterUser $masterUser): RedirectResponse
    {
        FaceEmbedding::where('master_user_uid', $masterUser->uid)->get()->each->delete();
        $masterUser->update(['id_face' => null]);
        Cache::forget('face_candidates_all');

        self::logAudit('RESET_FACE', "Mereset data biometrik wajah user {$masterUser->nama_lengkap} ({$masterUser->nomer_induk})");

        return back()->with('success', 'Data biometrik wajah user berhasil direset.');
    }

    public function regenerateQr(MasterUser $masterUser): RedirectResponse
    {
        $masterUser->update(['id_qr' => 'QR-'.strtoupper(Str::random(10))]);

        self::logAudit('REGENERATE_QR', "Membuat ulang QR ID user {$masterUser->nama_lengkap} ({$masterUser->nomer_induk})");

        return back()->with('success', 'QR ID Card berhasil dibuat ulang.');
    }

    public function destroy(MasterUser $masterUser): RedirectResponse
    {
        if ($masterUser->uid === auth()->id()) {
            return back()->withErrors(['user' => 'Tidak dapat menghapus akun yang sedang digunakan.']);
        }

        $name = "{$masterUser->nama_lengkap} ({$masterUser->nomer_induk})";
        $masterUser->delete();
        Cache::forget('face_candidates_all');

        self::logAudit('DELETE_USER', "Menghapus user {$name}");

        return back()->with('success', 'User berhasil dihapus.');
    }
}
