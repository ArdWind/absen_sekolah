<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermohonanIzin extends BaseModel
{
    protected $table = 'permohonan_izins';

    protected $fillable = [
        'nomer_induk',
        'nama_user',
        'izin_tanggal',
        'jenis_izin',
        'keterangan',
        'lampiran',
        'approver_uid',
        'approver_name',
        'status_approval',
        'approved_at',
        'reject_reason',
    ];

    protected $casts = [
        'izin_tanggal' => 'date',
        'approved_at' => 'datetime',
        'is_delete' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(MasterUser::class, 'nomer_induk', 'nomer_induk');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(MasterUser::class, 'approver_uid', 'uid');
    }
}
