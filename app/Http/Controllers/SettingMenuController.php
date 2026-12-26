<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\RoleAccess;
use App\Models\UserGroup;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingMenuController extends Controller
{
    use LogsActivity;

    public const LOCAL_ICONS = [
        'bi-speedometer2' => 'Dashboard',
        'bi-house' => 'Beranda',
        'bi-calendar-check' => 'Absensi',
        'bi-calendar3' => 'Jadwal',
        'bi-clock' => 'Jam',
        'bi-clock-history' => 'Riwayat',
        'bi-building' => 'Kelas',
        'bi-mortarboard' => 'Akademik',
        'bi-book' => 'Mapel',
        'bi-journal-text' => 'Jurnal',
        'bi-people' => 'User',
        'bi-person-badge' => 'Grup',
        'bi-person-check' => 'Verifikasi',
        'bi-person-plus' => 'Daftar',
        'bi-card-heading' => 'Kartu ID',
        'bi-envelope-paper' => 'Izin',
        'bi-check2-square' => 'Approve',
        'bi-clipboard-check' => 'Ceklis',
        'bi-file-earmark-text' => 'Laporan',
        'bi-printer' => 'Cetak',
        'bi-download' => 'Unduh',
        'bi-upload' => 'Unggah',
        'bi-qr-code' => 'QR',
        'bi-camera' => 'Kamera',
        'bi-graph-up' => 'Grafik',
        'bi-award' => 'Peringkat',
        'bi-gear' => 'Config',
        'bi-sliders' => 'Kontrol',
        'bi-tools' => 'Alat',
        'bi-wrench' => 'Perbaikan',
        'bi-list-nested' => 'Menu',
        'bi-shield-lock' => 'Akses',
        'bi-key' => 'Kunci',
        'bi-lock' => 'Proteksi',
        'bi-bell' => 'Notif',
        'bi-envelope' => 'Email',
        'bi-chat-dots' => 'Pesan',
        'bi-whatsapp' => 'WhatsApp',
        'bi-telephone' => 'Kontak',
        'bi-geo-alt' => 'Lokasi',
        'bi-link-45deg' => 'Link',
        'bi-globe' => 'Web',
        'bi-box-arrow-up-right' => 'Buka Tab',
        'bi-folder' => 'Arsip',
        'bi-database' => 'Data',
        'bi-hdd' => 'Penyimpanan',
        'bi-star' => 'Favorit',
        'bi-bookmark' => 'Tandai',
        'bi-tag' => 'Label',
        'bi-info-circle' => 'Info',
        'bi-question-circle' => 'Bantuan',
    ];

    public function index(Request $request): View
    {
        $query = Menu::orderBy('menu_order')->orderBy('menu_name');

        if ($search = trim((string) $request->get('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('menu_name', 'like', "%{$search}%")
                    ->orWhere('menu_code', 'like', "%{$search}%")
                    ->orWhere('route_name', 'like', "%{$search}%")
                    ->orWhere('menu_group', 'like', "%{$search}%");
            });
        }

        $menus = $query->paginate(10)->withQueryString();
        $routes = $this->availableGetRoutes();
        $groups = $this->availableGroups();
        $icons = self::LOCAL_ICONS;

        return view('setting_menu.index', compact('menus', 'routes', 'groups', 'icons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'menu_name' => ['required', 'string', 'max:100'],
            'menu_code' => ['nullable', 'string', 'max:64', 'alpha_dash', Rule::unique('menus', 'menu_code')],
            'menu_group' => ['nullable', 'string', 'max:64'],
            'new_group_name' => ['nullable', 'string', 'max:64'],
            'target_type' => ['required', 'in:route,url'],
            'route_name' => ['nullable', 'string', 'max:120'],
            'custom_url' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:64'],
            'menu_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $routeName = null;
        $customUrl = null;
        if ($data['target_type'] === 'url') {
            $customUrl = trim((string) ($data['custom_url'] ?? ''));
            if ($customUrl === '') {
                return back()->withErrors(['custom_url' => 'Link tujuan wajib diisi.'])->withInput();
            }
        } else {
            $routeName = $data['route_name'] ?? '';
            if (! $routeName || ! Route::has($routeName)) {
                return back()->withErrors(['route_name' => 'Halaman tujuan tidak ditemukan.'])->withInput();
            }
        }

        $code = ($data['menu_code'] ?? '') ?: Str::snake($data['menu_name']);
        if (Menu::where('menu_code', $code)->exists()) {
            $code .= '_'.strtolower(Str::random(4));
        }

        $group = $this->resolveMenuGroup($data['menu_group'] ?? '', $data['new_group_name'] ?? '');
        $icon = $group !== null ? ($data['icon'] ?: null) : null;

        $menu = Menu::create([
            'menu_code' => $code,
            'menu_name' => $data['menu_name'],
            'menu_group' => $group,
            'route_name' => $routeName,
            'custom_url' => $customUrl,
            'icon' => $icon,
            'menu_order' => $data['menu_order'],
        ]);

        // Auto-grant Administrator access to newly created menu
        $adminGroup = UserGroup::where('user_group', 'Administrator')->first();
        if ($adminGroup) {
            RoleAccess::firstOrCreate(
                ['user_group_uid' => $adminGroup->uid, 'menu_uid' => $menu->uid],
                ['can_access' => true, 'can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => true]
            );
        }

        self::logAudit('CREATE_MENU', "Menambahkan menu {$menu->menu_name} ({$menu->menu_code}) -> {$menu->route_name}.");

        return back()->with('success', "Menu {$menu->menu_name} berhasil ditambahkan.");
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $request->validate([
            'menu_name' => ['required', 'string', 'max:100'],
            'menu_group' => ['nullable', 'string', 'max:64'],
            'new_group_name' => ['nullable', 'string', 'max:64'],
            'target_type' => ['required', 'in:route,url'],
            'route_name' => ['nullable', 'string', 'max:120'],
            'custom_url' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:64'],
            'menu_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $routeName = null;
        $customUrl = null;
        if ($data['target_type'] === 'url') {
            $customUrl = trim((string) ($data['custom_url'] ?? ''));
            if ($customUrl === '') {
                return back()->withErrors(['custom_url' => 'Link tujuan wajib diisi.'])->withInput();
            }
        } else {
            $routeName = $data['route_name'] ?? '';
            if (! $routeName || ! Route::has($routeName)) {
                return back()->withErrors(['route_name' => 'Halaman tujuan tidak ditemukan.'])->withInput();
            }
        }

        $group = $this->resolveMenuGroup($data['menu_group'] ?? '', $data['new_group_name'] ?? '');
        $icon = $group !== null ? ($data['icon'] ?: null) : null;

        $menu->update([
            'menu_name' => $data['menu_name'],
            'menu_group' => $group,
            'route_name' => $routeName,
            'custom_url' => $customUrl,
            'icon' => $icon,
            'menu_order' => $data['menu_order'],
        ]);

        self::logAudit('UPDATE_MENU', "Memperbarui menu {$menu->menu_name} ({$menu->menu_code}).");

        return back()->with('success', "Menu {$menu->menu_name} berhasil diperbarui.");
    }

    public function reorder(Request $request, Menu $menu): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $ordered = Menu::orderBy('menu_order')->orderBy('menu_name')->get()->values();
        $index = $ordered->search(fn (Menu $m) => $m->uid === $menu->uid);

        if ($index !== false) {
            $swapIndex = $data['direction'] === 'up' ? $index - 1 : $index + 1;
            if ($swapIndex >= 0 && $swapIndex < $ordered->count()) {
                $target = $ordered[$swapIndex];
                $currentOrder = $menu->menu_order;
                $targetOrder = $target->menu_order;

                if ($currentOrder === $targetOrder) {
                    foreach ($ordered as $i => $item) {
                        $item->update(['menu_order' => $i + 1]);
                    }
                    $menu->refresh();
                    $target->refresh();
                    $currentOrder = $menu->menu_order;
                    $targetOrder = $target->menu_order;
                }

                $menu->update(['menu_order' => $targetOrder]);
                $target->update(['menu_order' => $currentOrder]);

                self::logAudit('REORDER_MENU', "Mengubah urutan menu {$menu->menu_name} ({$data['direction']}).");
            }
        }

        return back()->with('success', 'Urutan menu diperbarui.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $protected = ['dashboard', 'setting_menu', 'auth_config', 'user_group', 'audit_trail'];
        if (in_array($menu->menu_code, $protected, true)) {
            return back()->with('error', 'Menu inti sistem tidak dapat dihapus.');
        }

        $name = $menu->menu_name;
        $code = $menu->menu_code;
        $menu->delete();

        self::logAudit('DELETE_MENU', "Menghapus menu {$name} ({$code}).");

        return back()->with('success', "Menu {$name} berhasil dihapus.");
    }

    private function availableGetRoutes(): array
    {
        $list = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! $name || ! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $uri = $route->uri();
            if (
                str_starts_with($uri, 'api/') ||
                str_starts_with($uri, '_') ||
                str_contains($uri, '{') ||
                in_array($name, ['login', 'v1.kiosk.index', 'v1.audit-trail.export-pdf', 'v1.master-absensi.cetak', 'v1.master-absensi.export-csv'], true)
            ) {
                continue;
            }
            $list[$name] = $name.' (/'.$uri.')';
        }
        ksort($list);

        return $list;
    }

    private function availableGroups(): array
    {
        $groups = Menu::GROUPS;
        $dbGroups = Menu::whereNotNull('menu_group')->where('menu_group', '!=', '')->distinct()->pluck('menu_group');
        foreach ($dbGroups as $g) {
            if (! array_key_exists($g, $groups)) {
                $groups[$g] = ucwords(str_replace('_', ' ', $g));
            }
        }

        return $groups;
    }

    private function resolveMenuGroup(string $selectedGroup, string $newGroupName): ?string
    {
        if ($selectedGroup === '__new__') {
            $slug = Str::slug(trim($newGroupName), '_');

            return $slug !== '' ? $slug : null;
        }

        return $selectedGroup !== '' ? $selectedGroup : null;
    }
}
