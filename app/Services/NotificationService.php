<?php

namespace App\Services;

use App\Models\AuditTrail;
use App\Models\AuthConfig;
use App\Models\MasterUser;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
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

        $waCfg = $config->resolveWaConfig();
        if ($config->is_notif_wa && ! empty($wa) && ! empty($waCfg['url'])) {
            try {
                $res = self::sendWaGateway(
                    $waCfg['url'],
                    $waCfg['token'],
                    (string) $wa,
                    $message
                );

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

    /**
     * Build a PendingRequest for GoWA with optional Basic Auth.
     */
    public static function gowaHttp(string $token): PendingRequest
    {
        $http = Http::timeout(10)->acceptJson();
        if (str_contains($token, ':')) {
            [$user, $pass] = explode(':', $token, 2);
            $http = $http->withBasicAuth($user, $pass);
        } elseif ($token !== '') {
            $http = $http->withToken($token);
        }

        return $http;
    }

    /**
     * Extract GoWA base URL from full gateway URL (e.g. http://gowa:3000/send/message -> http://gowa:3000).
     */
    public static function gowaBaseUrl(string $url): string
    {
        $trimmed = rtrim(trim($url), '/');
        $pos = stripos($trimmed, '/send/message');

        return $pos !== false ? substr($trimmed, 0, $pos) : $trimmed;
    }

    /**
     * Send WhatsApp message via GoWA (/send/message + Basic Auth + X-Device-Id) or Bearer-token gateways (Fonnte, etc.).
     */
    public static function sendWaGateway(string $url, string $token, string $target, string $message): HttpResponse
    {
        $digits = preg_replace('/\D+/', '', $target) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }
        $normalizedTarget = $digits !== '' ? $digits : trim($target);

        $http = self::gowaHttp($token);
        $isGowa = str_contains(strtolower($url), '/send/message');

        if ($isGowa) {
            $baseUrl = self::gowaBaseUrl($url);
            $deviceId = Cache::remember('gowa_active_device_id', 60, function () use ($baseUrl, $token) {
                $res = self::gowaHttp($token)->get($baseUrl.'/devices');
                if (! $res->successful()) {
                    return null;
                }
                $devices = $res->json('results.data', []);
                foreach ($devices as $dev) {
                    if (($dev['state'] ?? '') === 'logged_in' && ! empty($dev['id'])) {
                        return $dev['id'];
                    }
                }

                return $devices[0]['id'] ?? null;
            });

            if (! empty($deviceId)) {
                $http = $http->withHeaders(['X-Device-Id' => (string) $deviceId]);
            }

            return $http->post($url, ['phone' => $normalizedTarget, 'message' => $message]);
        }

        return $http->post($url, ['target' => $normalizedTarget, 'message' => $message]);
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
