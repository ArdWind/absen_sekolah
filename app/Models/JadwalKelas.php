<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalKelas extends BaseModel
{
    protected $table = 'jadwal_kelas';

    protected $fillable = [
        'kelas_uid',
        'hari',
        'jam_ke',
        'jam_mulai',
        'jam_selesai',
        'tipe',
        'mapel_uid',
        'keterangan',
    ];

    public const HARI_LIST = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public const TIPE_LIST = ['Pelajaran', 'Istirahat', 'Pembiasaan'];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_uid', 'uid');
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class, 'mapel_uid', 'uid');
    }
}
