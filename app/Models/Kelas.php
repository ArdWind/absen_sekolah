<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends BaseModel
{
    protected $table = 'kelas';

    protected $fillable = [
        'nama_kelas',
        'jurusan',
        'wali_kelas',
        'jam_masuk_batas',
        'jam_pulang_mulai',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(MasterUser::class, 'kelas_uid', 'uid');
    }
}
