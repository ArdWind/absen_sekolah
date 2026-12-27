<?php

namespace App\Jobs;

use App\Models\MasterUser;
use App\Models\PermohonanIzin;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendIzinNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $izinUid,
        public string $eventType = 'created', // created | approved | rejected
    ) {}

    public function handle(): void
    {
        $izin = PermohonanIzin::with('user.userGroup', 'user.kelas')->find($this->izinUid);
        if (! $izin || ! $izin->user) {
            return;
        }

        $requester = $izin->user;
        $tanggalLabel = $izin->izin_tanggal ? $izin->izin_tanggal->format('d M Y') : '-';

        if ($this->eventType === 'created') {
            if (! NotificationService::isStudent($requester) || empty($izin->approver_uid)) {
                return;
            }

            $wali = MasterUser::find($izin->approver_uid);
            if (! $wali) {
                return;
            }

            $kelasLabel = $requester->kelas
                ? trim($requester->kelas->nama_kelas.' '.$requester->kelas->jurusan)
                : '-';

            $message = sprintf(
                "[Permohonan %s] Siswa %s (%s - %s) mengajukan %s untuk tanggal %s. Keterangan: %s. Silakan periksa menu Approve Izin.",
                $izin->jenis_izin,
                $izin->nama_user,
                $izin->nomer_induk,
                $kelasLabel,
                $izin->jenis_izin,
                $tanggalLabel,
                $izin->keterangan ?: '-'
            );

            NotificationService::send(
                $wali->notif_mail,
                $wali->notif_wa,
                'Permohonan Izin Siswa: '.$izin->nama_user,
                $message
            );

            return;
        }

        if ($this->eventType === 'approved') {
            $message = sprintf(
                "[Izin Disetujui] Permohonan %s untuk %s (%s) pada tanggal %s telah DISETUJUI.",
                $izin->jenis_izin,
                $izin->nama_user,
                $izin->nomer_induk,
                $tanggalLabel
            );

            NotificationService::send(
                $requester->notif_mail,
                $requester->notif_wa,
                'Permohonan Izin Disetujui: '.$izin->nama_user,
                $message
            );

            return;
        }

        if ($this->eventType === 'rejected') {
            $message = sprintf(
                "[Izin Ditolak] Permohonan %s untuk %s (%s) pada tanggal %s DITOLAK. Alasan: %s.",
                $izin->jenis_izin,
                $izin->nama_user,
                $izin->nomer_induk,
                $tanggalLabel,
                $izin->reject_reason ?: '-'
            );

            NotificationService::send(
                $requester->notif_mail,
                $requester->notif_wa,
                'Permohonan Izin Ditolak: '.$izin->nama_user,
                $message
            );
        }
    }
}
