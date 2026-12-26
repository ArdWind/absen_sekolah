<?php

namespace App\Http\Controllers;

use App\Models\UserGroup;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserGroupController extends Controller
{
    use LogsActivity;

    public function index(\Illuminate\Http\Request $request): View
    {
        $query = UserGroup::withCount('users')->orderBy('user_group');

        if ($q = trim((string) $request->get('q', ''))) {
            $query->where('user_group', 'like', "%{$q}%");
        }

        $groups = $query->paginate(10)->withQueryString();

        return view('user_group.index', compact('groups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_group' => ['required', 'string', 'max:100'],
        ]);

        $group = UserGroup::create([
            'user_group' => $data['user_group'],
            'is_admin_group' => $request->boolean('is_admin_group'),
            'is_device_group' => $request->boolean('is_device_group'),
        ]);

        self::logAudit('CREATE_USER_GROUP', 'Menambahkan User Group: '.$group->user_group);

        return back()->with('success', 'User Group berhasil ditambahkan.');
    }

    public function update(Request $request, UserGroup $userGroup): RedirectResponse
    {
        $data = $request->validate([
            'user_group' => ['required', 'string', 'max:100'],
        ]);

        $userGroup->update([
            'user_group' => $data['user_group'],
            'is_admin_group' => $request->boolean('is_admin_group'),
            'is_device_group' => $request->boolean('is_device_group'),
        ]);

        self::logAudit('UPDATE_USER_GROUP', 'Mengubah User Group: '.$userGroup->user_group);

        return back()->with('success', 'User Group berhasil diperbarui.');
    }

    public function destroy(UserGroup $userGroup): RedirectResponse
    {
        if ($userGroup->users()->exists()) {
            return back()->withErrors(['group' => 'User Group masih memiliki pengguna aktif.']);
        }

        $name = $userGroup->user_group;
        $userGroup->delete();

        self::logAudit('DELETE_USER_GROUP', 'Menghapus User Group: '.$name);

        return back()->with('success', 'User Group berhasil dihapus.');
    }
}
