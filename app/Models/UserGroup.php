<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserGroup extends BaseModel
{
    protected $table = 'user_groups';

    protected $fillable = [
        'user_group',
        'is_admin_group',
        'is_device_group',
    ];

    protected $casts = [
        'is_admin_group' => 'boolean',
        'is_device_group' => 'boolean',
        'is_delete' => 'boolean',
    ];

    public function roleAccesses(): HasMany
    {
        return $this->hasMany(RoleAccess::class, 'user_group_uid', 'uid');
    }

    public function users(): HasMany
    {
        return $this->hasMany(MasterUser::class, 'user_group_uid', 'uid');
    }
}
