<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleAccess extends BaseModel
{
    protected $table = 'role_accesses';

    protected $fillable = [
        'user_group_uid',
        'menu_uid',
        'can_access',
        'can_create',
        'can_read',
        'can_update',
        'can_delete',
    ];

    protected $casts = [
        'can_access' => 'boolean',
        'can_create' => 'boolean',
        'can_read' => 'boolean',
        'can_update' => 'boolean',
        'can_delete' => 'boolean',
        'is_delete' => 'boolean',
    ];

    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'user_group_uid', 'uid');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_uid', 'uid');
    }
}
