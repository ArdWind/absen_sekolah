<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceConfig extends BaseModel
{
    protected $table = 'device_configs';

    protected $fillable = [
        'master_user_uid',
        'kiosk_pin',
        'jam_masuk_batas',
        'jam_pulang_mulai',
        'is_face_active',
        'is_qr_active',
        'is_emoney_active',
    ];

    protected $casts = [
        'is_face_active' => 'boolean',
        'is_qr_active' => 'boolean',
        'is_emoney_active' => 'boolean',
        'is_delete' => 'boolean',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(MasterUser::class, 'master_user_uid', 'uid');
    }
}
