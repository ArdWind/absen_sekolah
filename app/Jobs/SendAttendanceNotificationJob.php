<?php

namespace App\Jobs;

use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAttendanceNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $userUid,
        public string $absensiUid,
        public string $eventLabel = 'Absen Masuk',
    ) {}

    public function handle(): void
    {
        $user = MasterUser::with('userGroup')->find($this->userUid);
        $absensi = MasterAbsensi::find($this->absensiUid);

        if (! $user || ! $absensi) {
            return;
        }

        // Notifikasi absensi hanya berlaku untuk grup siswa (kontak orang tua/wali)
        if (! NotificationService::isStudent($user)) {
            return;
        }

        $message = sprintf(
            "[%s] %s (%s) berhasil tercatat pada %s via %s. Status: %s.",
            $this->eventLabel,
            $user->nama_lengkap,
            $user->nomer_induk,
            $absensi->time_stamp->format('d M Y H:i'),
            strtoupper($absensi->absen_via),
            $absensi->status
        );

        NotificationService::send(
            $user->notif_mail,
            $user->notif_wa,
            'Notifikasi Presensi: '.$this->eventLabel,
            $message
        );
    }
}
