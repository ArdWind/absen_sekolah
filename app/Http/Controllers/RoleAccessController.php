<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\RoleAccess;
use App\Models\UserGroup;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleAccessController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $groups = UserGroup::where('is_admin_group', false)
            ->where('is_device_group', false)
            ->orderBy('user_group')
            ->get();

        $selectedGroupUid = $request->get('user_group_uid', $groups->first()?->uid);
        $selectedGroup = $groups->firstWhere('uid', $selectedGroupUid);
        $menus = Menu::orderBy('menu_order')->get();

        $accessMap = collect();
        if ($selectedGroup) {
            $accessMap = RoleAccess::where('user_group_uid', $selectedGroup->uid)
                ->get()
                ->keyBy('menu_uid');
        }

        return view('role_access.index', compact('groups', 'selectedGroup', 'menus', 'accessMap'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_group_uid' => ['required', 'exists:user_groups,uid'],
            'permissions' => ['nullable', 'array'],
        ]);

        $group = UserGroup::findOrFail($data['user_group_uid']);
        $menus = Menu::all();
        $perms = $data['permissions'] ?? [];

        foreach ($menus as $menu) {
            $row = $perms[$menu->uid] ?? [];
            $canRead = ! empty($row['can_read']);
            RoleAccess::updateOrCreate(
                [
                    'user_group_uid' => $group->uid,
                    'menu_uid' => $menu->uid,
                ],
                [
                    'can_access' => $canRead,
                    'can_read' => $canRead,
                    'can_create' => $canRead && ! empty($row['can_create']),
                    'can_update' => $canRead && ! empty($row['can_update']),
                    'can_delete' => $canRead && ! empty($row['can_delete']),
                ]
            );
        }

        self::logAudit('UPDATE_ROLE_ACCESS', 'Memperbarui matriks hak akses untuk grup: '.$group->user_group);

        return redirect()
            ->route('v1.auth-config.index', ['tab' => 'role-access', 'user_group_uid' => $group->uid])
            ->with('success', 'Matriks hak akses untuk '.$group->user_group.' berhasil disimpan.');
    }
}
