<?php

namespace App\Models;

class AuditTrail extends BaseModel
{
    protected $table = 'audit_trails';

    protected $fillable = [
        'time_stamp',
        'action',
        'user_name',
        'note',
    ];

    protected $casts = [
        'time_stamp' => 'datetime',
        'is_delete' => 'boolean',
    ];
}
