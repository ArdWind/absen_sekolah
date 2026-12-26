<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends BaseModel
{
    protected $table = 'menus';

    protected $fillable = [
        'menu_code',
        'menu_name',
        'menu_group',
        'route_name',
        'custom_url',
        'icon',
        'menu_order',
    ];

    public const GROUPS = [
        '' => 'Menu Utama (Tanpa Grup)',
        'master_data' => 'Master Data',
        'perizinan' => 'Perizinan',
        'admin_tools' => 'Admin Tools',
    ];

    protected $casts = [
        'menu_order' => 'integer',
        'is_delete' => 'boolean',
    ];

    public function roleAccesses(): HasMany
    {
        return $this->hasMany(RoleAccess::class, 'menu_uid', 'uid');
    }
}
