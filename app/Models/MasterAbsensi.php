<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterAbsensi extends BaseModel
{
    protected $table = 'master_absensi';

    protected $fillable = [
        'nomer_induk',
        'absen_via',
        'tanggal',
        'jam_masuk',
        'jam_keluar',
        'status',
        'time_stamp',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'time_stamp' => 'datetime',
        'is_delete' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(MasterUser::class, 'nomer_induk', 'nomer_induk');
    }
}
