<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends BaseModel
{
    protected $table = 'menus';

    protected $fillable = [
        'menu_code',
        'menu_name',
        'menu_order',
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
