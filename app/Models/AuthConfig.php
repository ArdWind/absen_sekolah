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
        'minio_endpoint',
        'minio_region',
        'minio_bucket',
        'minio_access_key',
        'minio_secret_key',
        'minio_use_path_style',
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
            'minio_endpoint' => 'http://minio:9000',
            'minio_region' => 'us-east-1',
            'minio_bucket' => 'absensi-kiosk',
            'minio_access_key' => 'root',
            'minio_secret_key' => 'localminio',
            'minio_use_path_style' => true,
            'mail_host' => 'mailpit',
            'mail_port' => 1025,
            'mail_from_address' => 'absensi@sekolah.sch.id',
            'mail_from_name' => 'SMK My School',
        ]);
    }
}
