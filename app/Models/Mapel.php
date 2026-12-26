<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mapel extends BaseModel
{
    protected $table = 'mapels';

    protected $fillable = [
        'kode_mapel',
        'jenis',
        'nama_mapel',
        'jurusan',
        'guru_uid',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(MasterUser::class, 'guru_uid', 'uid');
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(JadwalKelas::class, 'mapel_uid', 'uid');
    }
}
