<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Mapel extends BaseModel
{
    protected $table = 'mapels';

    protected $fillable = [
        'jenis',
        'nama_mapel',
    ];

    public function jadwals(): HasMany
    {
        return $this->hasMany(MapelJadwal::class, 'mapel_uid', 'uid');
    }

    public function syncJadwals(array $schedules): void
    {
        $this->jadwals()->get()->each(function (MapelJadwal $j) {
            $j->syncKelas([]);
            $j->delete();
        });

        foreach ($schedules as $item) {
            $jadwal = MapelJadwal::create([
                'mapel_uid' => $this->uid,
                'pic_guru_uid' => $item['pic_guru_uid'],
                'hari' => $item['hari'],
                'jam_mulai' => $item['jam_mulai'],
                'jam_selesai' => $item['jam_selesai'],
            ]);
            $jadwal->syncKelas($item['kelas_uids'] ?? []);
        }
    }
}
