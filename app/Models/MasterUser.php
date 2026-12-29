<?php

namespace App\Models;

use App\Traits\HasUuidAndSoftDelete;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class MasterUser extends Authenticatable
{
    use HasApiTokens, HasUuidAndSoftDelete, Notifiable;

    protected $table = 'master_users';

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_group_uid',
        'kelas_uid',
        'nomer_induk',
        'nama_lengkap',
        'jenis_kelamin',
        'password',
        'id_face',
        'id_qr',
        'id_finger',
        'id_emoney',
        'notif_mail',
        'notif_wa',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_delete' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            if (empty($user->id_qr)) {
                $user->id_qr = 'QR-'.strtoupper(Str::random(10));
            }
        });
    }

    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'user_group_uid', 'uid');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_uid', 'uid');
    }

    public function faceEmbeddings(): HasMany
    {
        return $this->hasMany(FaceEmbedding::class, 'master_user_uid', 'uid');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(MasterAbsensi::class, 'nomer_induk', 'nomer_induk');
    }

    public function deviceConfig(): HasOne
    {
        return $this->hasOne(DeviceConfig::class, 'master_user_uid', 'uid');
    }

    public function isAdmin(): bool
    {
        return (bool) ($this->userGroup?->is_admin_group ?? false);
    }

    public function isDevice(): bool
    {
        return (bool) ($this->userGroup?->is_device_group ?? false);
    }

    public function hasPermission(string $menuCode, string $action = 'read'): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isDevice()) {
            return false;
        }

        $access = $this->userGroup?->roleAccesses()
            ->whereHas('menu', fn ($q) => $q->where('menu_code', $menuCode))
            ->first();

        if (! $access || ! $access->can_read) {
            return false;
        }

        return match ($action) {
            'access', 'read' => true,
            'create' => (bool) $access->can_create,
            'update' => (bool) $access->can_update,
            'delete' => (bool) $access->can_delete,
            default => true,
        };
    }

    public function isPersonalScopeOnly(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        $groupName = strtolower((string) ($this->userGroup?->user_group ?? ''));

        return in_array($groupName, ['murid', 'siswa', 'karyawan'], true);
    }

    public function isWaliKelasScope(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        $groupName = strtolower((string) ($this->userGroup?->user_group ?? ''));

        return str_contains($groupName, 'wali') && ! empty($this->kelas_uid);
    }

    /**
     * Resolve attendance schedule:
     * - Murid / Siswa with a class use today's Master Jadwal (jadwal_kelas) for their class,
     *   falling back to Kiosk/Global schedule if today has no scheduled classes.
     * - Non-student staff (Guru, TU, Wali Kelas, Kepsek, Karyawan) use Kiosk/Global schedule.
     *
     * @return array{jam_masuk_batas: string, jam_pulang_mulai: string, source: string}
     */
    public function resolveAttendanceSchedule(AuthConfig $config, ?DeviceConfig $deviceConfig = null): array
    {
        $groupName = strtolower((string) ($this->userGroup?->user_group ?? ''));
        $isStudent = in_array($groupName, ['murid', 'siswa'], true);

        $fallbackMasuk = $deviceConfig?->jam_masuk_batas ?: $config->jam_masuk_batas;
        $fallbackPulang = $deviceConfig?->jam_pulang_mulai ?: $config->jam_pulang_mulai;

        if ($isStudent && $this->kelas_uid) {
            $dayMap = [
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
            ];
            $hariIni = $dayMap[now()->dayOfWeekIso] ?? null;

            if ($hariIni) {
                $todaySlots = JadwalKelas::where('kelas_uid', $this->kelas_uid)
                    ->where('hari', $hariIni)
                    ->where('tipe', 'Pelajaran')
                    ->get(['jam_mulai', 'jam_selesai']);

                if ($todaySlots->isNotEmpty()) {
                    return [
                        'jam_masuk_batas' => (string) $todaySlots->min('jam_mulai'),
                        'jam_pulang_mulai' => (string) $todaySlots->max('jam_selesai'),
                        'source' => 'jadwal_kelas',
                    ];
                }
            }
        }

        return [
            'jam_masuk_batas' => $fallbackMasuk,
            'jam_pulang_mulai' => $fallbackPulang,
            'source' => $deviceConfig ? 'kiosk' : 'global',
        ];
    }
}
