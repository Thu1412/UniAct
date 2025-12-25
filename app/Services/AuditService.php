<?php
namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    public static function log(string $table, string $action, $entityId = null, array $changes = null)
    {
        $user = Auth::user();
        AuditLog::create([
            'user_id' => $user->id ?? null,
            'table_name' => $table,
            'action' => $action,
            'entity_id' => $entityId,
            'changes_json' => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}
