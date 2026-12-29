<?php

namespace App\Models;

class AuthConfig extends BaseModel
{
    protected $table = 'auth_configs';

    protected $fillable = [
        'is_face_active',
        'is_qr_active',
        'is_finger_active',
        'is_emoney_active',
        'is_notif_email',
        'is_notif_wa',
        'wa_api_url',
        'wa_api_token',
        'kiosk_pin',
        'jam_masuk_batas',
        'jam_pulang_mulai',
        'minio_source',
        'minio_endpoint',
        'minio_region',
        'minio_bucket',
        'minio_access_key',
        'minio_secret_key',
        'minio_use_path_style',
        'mail_source',
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_encryption',
        'mail_from_address',
        'mail_from_name',
        'is_maintenance',
        'maintenance_message',
    ];

    protected $casts = [
        'is_face_active' => 'boolean',
        'is_qr_active' => 'boolean',
        'is_finger_active' => 'boolean',
        'is_emoney_active' => 'boolean',
        'is_notif_email' => 'boolean',
        'is_notif_wa' => 'boolean',
        'minio_use_path_style' => 'boolean',
        'mail_port' => 'integer',
        'is_maintenance' => 'boolean',
        'is_delete' => 'boolean',
    ];

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'is_face_active' => true,
            'is_qr_active' => true,
            'is_finger_active' => false,
            'is_emoney_active' => false,
            'is_notif_email' => false,
            'is_notif_wa' => false,
            'kiosk_pin' => '123456',
            'jam_masuk_batas' => '07:15:00',
            'jam_pulang_mulai' => '12:00:00',
            'minio_source' => 'env',
            'minio_endpoint' => config('filesystems.disks.minio.endpoint', 'http://minio:9000'),
            'minio_region' => config('filesystems.disks.minio.region', 'us-east-1'),
            'minio_bucket' => config('filesystems.disks.minio.bucket', 'absensi-kiosk'),
            'minio_access_key' => config('filesystems.disks.minio.key', 'minioadmin'),
            'minio_secret_key' => config('filesystems.disks.minio.secret', ''),
            'minio_use_path_style' => (bool) config('filesystems.disks.minio.use_path_style_endpoint', true),
            'mail_source' => 'env',
            'mail_host' => config('mail.mailers.smtp.host', 'mailpit'),
            'mail_port' => (int) config('mail.mailers.smtp.port', 1025),
            'mail_from_address' => config('mail.from.address', 'absensi@sekolah.sch.id'),
            'mail_from_name' => config('mail.from.name', 'SMK My School'),
        ]);
    }

    /**
     * Resolve active MinIO configuration from .env or DB depending on minio_source.
     *
     * @return array{source:string,endpoint:string,region:string,bucket:string,key:string,secret:string,use_path_style:bool}
     */
    public function resolveMinioConfig(): array
    {
        $source = ($this->minio_source ?? 'env') === 'db' ? 'db' : 'env';
        $envDisk = config('filesystems.disks.minio', []);

        if ($source === 'db') {
            return [
                'source' => 'db',
                'endpoint' => (string) ($this->minio_endpoint ?: ($envDisk['endpoint'] ?? 'http://minio:9000')),
                'region' => (string) ($this->minio_region ?: ($envDisk['region'] ?? 'us-east-1')),
                'bucket' => (string) ($this->minio_bucket ?: ($envDisk['bucket'] ?? 'absensi-kiosk')),
                'key' => (string) ($this->minio_access_key ?: ($envDisk['key'] ?? '')),
                'secret' => (string) ($this->minio_secret_key ?: ($envDisk['secret'] ?? '')),
                'use_path_style' => (bool) ($this->minio_use_path_style ?? true),
            ];
        }

        return [
            'source' => 'env',
            'endpoint' => (string) ($envDisk['endpoint'] ?? 'http://minio:9000'),
            'region' => (string) ($envDisk['region'] ?? 'us-east-1'),
            'bucket' => (string) ($envDisk['bucket'] ?? 'absensi-kiosk'),
            'key' => (string) ($envDisk['key'] ?? ''),
            'secret' => (string) ($envDisk['secret'] ?? ''),
            'use_path_style' => (bool) ($envDisk['use_path_style_endpoint'] ?? true),
        ];
    }

    /**
     * Resolve active SMTP configuration from .env or DB depending on mail_source.
     *
     * @return array{source:string,host:string,port:int,username:?string,password:?string,encryption:?string,from_address:string,from_name:string}
     */
    public function resolveMailConfig(): array
    {
        $source = ($this->mail_source ?? 'env') === 'db' ? 'db' : 'env';

        if ($source === 'db') {
            return [
                'source' => 'db',
                'host' => (string) ($this->mail_host ?: config('mail.mailers.smtp.host', '127.0.0.1')),
                'port' => (int) ($this->mail_port ?: config('mail.mailers.smtp.port', 1025)),
                'username' => $this->mail_username ?: null,
                'password' => $this->mail_password ?: null,
                'encryption' => $this->mail_encryption ?: null,
                'from_address' => (string) ($this->mail_from_address ?: config('mail.from.address', 'absensi@sekolah.sch.id')),
                'from_name' => (string) ($this->mail_from_name ?: config('mail.from.name', 'Sistem Absensi Sekolah')),
            ];
        }

        return [
            'source' => 'env',
            'host' => (string) config('mail.mailers.smtp.host', '127.0.0.1'),
            'port' => (int) config('mail.mailers.smtp.port', 1025),
            'username' => config('mail.mailers.smtp.username') ?: null,
            'password' => config('mail.mailers.smtp.password') ?: null,
            'encryption' => config('mail.mailers.smtp.scheme') ?: null,
            'from_address' => (string) config('mail.from.address', 'absensi@sekolah.sch.id'),
            'from_name' => (string) config('mail.from.name', 'Sistem Absensi Sekolah'),
        ];
    }

    /**
     * Resolve active WhatsApp Gateway configuration (DB override or .env default).
     *
     * @return array{url:string,token:string}
     */
    public function resolveWaConfig(): array
    {
        return [
            'url' => (string) ($this->wa_api_url ?: config('services.wa.url', 'http://gowa:3000/send/message')),
            'token' => (string) ($this->wa_api_token ?: config('services.wa.token', '')),
        ];
    }
}
