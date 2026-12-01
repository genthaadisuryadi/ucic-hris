<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function record(
        string $activity,
        string $module,
        ?int $recordId = null,
        ?string $details = null,
        ?int $userId = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'activity' => $activity,
            'module' => $module,
            'record_id' => $recordId,
            'details' => $details,
            'ip_address' => request()?->ip(),
        ]);
    }
}