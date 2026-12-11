<?php

namespace App\Support;

use App\Models\AuditLog;

class AuditLogger
{
    public function __construct(private readonly ToolkitRegistry $registry) {}

    /**
     * Catat aktivitas administrasi ke tabel audit_logs.
     * Pada Phase 2B, aktor otomatis akan membaca nama user yang login.
     *
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public function record(
        string $action,
        string $entityType,
        ?int $entityId,
        string $entityLabel,
        string $summary,
        ?array $changes = null
    ): AuditLog {
        $actorName = auth()->user()?->name ?: $this->registry->userName();

        return AuditLog::query()->create([
            'actor_name' => $actorName,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'entity_label' => $entityLabel,
            'summary' => $summary,
            'changes' => $changes !== null && $changes !== [] ? $changes : null,
        ]);
    }
}
