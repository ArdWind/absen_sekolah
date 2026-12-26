<?php

namespace App\Jobs;

use App\Models\AuthConfig;
use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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
        $config = AuthConfig::current();
        $user = MasterUser::find($this->userUid);
        $absensi = MasterAbsensi::find($this->absensiUid);

        if (! $user || ! $absensi) {
            return;
        }

        $message = sprintf(
            "[%s] %s (%s) berhasil tercatat pada %s via %s. Status: %s.",
            $this->eventLabel,
            $user->nama_lengkap,
            $user->nomer_induk,
            $absensi->time_stamp->format('d/m/Y H:i:s'),
            strtoupper($absensi->absen_via),
            $absensi->status
        );

        if ($config->is_notif_email && ! empty($user->notif_mail)) {
            try {
                if (! empty($config->mail_host)) {
                    config([
                        'mail.mailers.smtp.host' => $config->mail_host,
                        'mail.mailers.smtp.port' => $config->mail_port ?: 1025,
                        'mail.mailers.smtp.username' => $config->mail_username ?: null,
                        'mail.mailers.smtp.password' => $config->mail_password ?: null,
                        'mail.mailers.smtp.scheme' => $config->mail_encryption ?: null,
                        'mail.from.address' => $config->mail_from_address ?: config('mail.from.address'),
                        'mail.from.name' => $config->mail_from_name ?: config('mail.from.name'),
                    ]);
                }

                Mail::raw($message, function ($mail) use ($user) {
                    $mail->to($user->notif_mail)
                        ->subject('Notifikasi Presensi: '.$this->eventLabel);
                });
            } catch (\Throwable $e) {
                Log::warning('Gagal kirim email notifikasi presensi: '.$e->getMessage());
            }
        }

        if ($config->is_notif_wa && ! empty($user->notif_wa) && ! empty($config->wa_api_url)) {
            try {
                Http::timeout(5)
                    ->withToken((string) $config->wa_api_token)
                    ->post($config->wa_api_url, [
                        'target' => $user->notif_wa,
                        'message' => $message,
                    ]);
            } catch (\Throwable $e) {
                Log::warning('Gagal kirim WhatsApp notifikasi presensi: '.$e->getMessage());
            }
        }
    }
}
