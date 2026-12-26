<?php

namespace App\Traits;

use App\Models\AuditTrail;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    public static function logAudit(string $action, string $note, ?string $actorName = null): void
    {
        $user = Auth::user();
        $userName = $actorName ?? ($user?->nama_lengkap ?? $user?->nomer_induk ?? 'System');

        AuditTrail::create([
            'time_stamp' => now(),
            'action' => $action,
            'user_name' => $userName,
            'note' => $note,
        ]);
    }
}
