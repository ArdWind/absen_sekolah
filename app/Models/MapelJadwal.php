<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MapelJadwal extends BaseModel
{
    protected $table = 'mapel_jadwals';

    protected $fillable = [
        'mapel_uid',
        'pic_guru_uid',
        'hari',
        'jam_mulai',
        'jam_selesai',
    ];

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class, 'mapel_uid', 'uid');
    }

    public function picGuru(): BelongsTo
    {
        return $this->belongsTo(MasterUser::class, 'pic_guru_uid', 'uid');
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'mapel_kelas', 'mapel_jadwal_uid', 'kelas_uid')
            ->wherePivot('is_delete', false)
            ->where('kelas.is_delete', false);
    }

    public function syncKelas(array $kelasUids): void
    {
        DB::table('mapel_kelas')
            ->where('mapel_jadwal_uid', $this->uid)
            ->update(['is_delete' => true, 'updated_at' => now()]);

        foreach (array_unique(array_filter($kelasUids)) as $kelasUid) {
            DB::table('mapel_kelas')->insert([
                'uid' => (string) Str::uuid(),
                'mapel_jadwal_uid' => $this->uid,
                'kelas_uid' => $kelasUid,
                'created_at' => now(),
                'updated_at' => now(),
                'is_delete' => false,
            ]);
        }
    }
}
