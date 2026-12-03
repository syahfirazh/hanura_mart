<?php

namespace App\Support;

use App\Models\AuditLog;

/**
 * Pencatatan audit log untuk aktivitas penting.
 */
class Audit
{
    public static function record(string $action, string $description, ?string $entityType = null, ?int $entityId = null): void
    {
        try {
            AuditLog::create([
                'user_id'     => auth()->id(),
                'action'      => $action,
                'description' => $description,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'ip_address'  => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e); // audit tidak boleh menggagalkan proses utama
        }
    }
}
