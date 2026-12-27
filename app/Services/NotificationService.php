<?php

namespace App\Services;

use App\Models\AuditTrail;
use App\Models\AuthConfig;
use App\Models\MasterUser;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NotificationService
{
    public static function isStudent(?MasterUser $user): bool
    {
        if (! $user) {
            return false;
        }

        $user->loadMissing('userGroup');
        $groupLower = strtolower((string) ($user->userGroup?->user_group ?? ''));

        return in_array($groupLower, ['murid', 'siswa'], true);
    }

    public static function send(?string $email, ?string $wa, string $subject, string $message): void
    {
        $config = AuthConfig::current();

        if ($config->is_notif_email && ! empty($email)) {
            try {
                $mailCfg = $config->resolveMailConfig();
                if (! empty($mailCfg['host'])) {
                    config([
                        'mail.default' => 'smtp',
                        'mail.mailers.smtp.host' => $mailCfg['host'],
                        'mail.mailers.smtp.port' => $mailCfg['port'],
                        'mail.mailers.smtp.username' => $mailCfg['username'],
                        'mail.mailers.smtp.password' => $mailCfg['password'],
                        'mail.mailers.smtp.scheme' => $mailCfg['encryption'],
                        'mail.from.address' => $mailCfg['from_address'],
                        'mail.from.name' => $mailCfg['from_name'],
                    ]);
                }

                Mail::raw($message, function ($mail) use ($email, $subject) {
                    $mail->to($email)->subject($subject);
                });
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim email notifikasi ({$subject}): ".$e->getMessage());
                self::recordFailureAudit('NOTIF_EMAIL_FAILED', "Gagal kirim email ({$subject}) ke {$email}: ".Str::limit($e->getMessage(), 200));
            }
        }

        if ($config->is_notif_wa && ! empty($wa) && ! empty($config->wa_api_url)) {
            try {
                $res = Http::timeout(5)
                    ->withToken((string) $config->wa_api_token)
                    ->post($config->wa_api_url, [
                        'target' => $wa,
                        'message' => $message,
                    ]);

                if (! $res->successful()) {
                    $err = "HTTP {$res->status()}: ".Str::limit($res->body(), 150);
                    Log::warning("Gagal kirim WhatsApp notifikasi ({$subject}): {$err}");
                    self::recordFailureAudit('NOTIF_WA_FAILED', "Gagal kirim WA ({$subject}) ke {$wa}: {$err}");
                }
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim WhatsApp notifikasi ({$subject}): ".$e->getMessage());
                self::recordFailureAudit('NOTIF_WA_FAILED', "Gagal kirim WA ({$subject}) ke {$wa}: ".Str::limit($e->getMessage(), 200));
            }
        }
    }

    private static function recordFailureAudit(string $action, string $note): void
    {
        try {
            AuditTrail::create([
                'time_stamp' => now(),
                'action' => $action,
                'user_name' => 'System (Notifikasi)',
                'note' => $note,
            ]);
        } catch (\Throwable) {
            // Jangan sampai kegagalan logging audit menghentikan proses utama
        }
    }
}
