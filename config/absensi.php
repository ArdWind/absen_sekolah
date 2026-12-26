<?php

return [
    'face_service_url' => env('FACE_SERVICE_URL', 'http://host.docker.internal:8001'),
    'face_match_threshold' => (float) env('FACE_MATCH_THRESHOLD', 0.45),
    'cooldown_minutes' => (int) env('ABSENSI_COOLDOWN_MINUTES', 5),
    'jam_masuk_batas' => env('ABSENSI_JAM_MASUK_BATAS', '07:15:00'),
    'jam_pulang_mulai' => env('ABSENSI_JAM_PULANG_MULAI', '12:00:00'),
    'minio_disk' => 'minio',
];
