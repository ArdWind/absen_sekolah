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

    public function hasPermission(string $menuCode, string $action = 'access'): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isDevice()) {
            return false;
        }

        $column = match ($action) {
            'access' => 'can_access',
            'create' => 'can_create',
            'read' => 'can_read',
            'update' => 'can_update',
            'delete' => 'can_delete',
            default => 'can_access',
        };

        $access = $this->userGroup?->roleAccesses()
            ->whereHas('menu', fn ($q) => $q->where('menu_code', $menuCode))
            ->first();

        return (bool) ($access?->{$column} ?? false);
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
     * - Murid / Siswa with a class use their class schedule (jam kelas).
     * - Non-student staff (Guru, TU, Wali Kelas, Kepsek, Karyawan) use global AuthConfig schedule (jam global).
     *
     * @return array{jam_masuk_batas: string, jam_pulang_mulai: string, source: string}
     */
    public function resolveAttendanceSchedule(AuthConfig $config, ?DeviceConfig $deviceConfig = null): array
    {
        $groupName = strtolower((string) ($this->userGroup?->user_group ?? ''));
        $isStudent = in_array($groupName, ['murid', 'siswa'], true);

        if ($isStudent && $this->kelas) {
            return [
                'jam_masuk_batas' => $this->kelas->jam_masuk_batas ?: ($deviceConfig?->jam_masuk_batas ?: $config->jam_masuk_batas),
                'jam_pulang_mulai' => $this->kelas->jam_pulang_mulai ?: ($deviceConfig?->jam_pulang_mulai ?: $config->jam_pulang_mulai),
                'source' => 'kelas',
            ];
        }

        return [
            'jam_masuk_batas' => $deviceConfig?->jam_masuk_batas ?: $config->jam_masuk_batas,
            'jam_pulang_mulai' => $deviceConfig?->jam_pulang_mulai ?: $config->jam_pulang_mulai,
            'source' => 'global',
        ];
    }
}
