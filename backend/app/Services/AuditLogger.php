<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'remember_token',
        'token',
        'plain_text_token',
    ];

    /**
     * Record an append-only audit log entry without leaking sensitive fields.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(
        string $action,
        string $entityType,
        int $entityId,
        ?User $actor,
        ?array $before = null,
        ?array $after = null,
        ?string $ipAddress = null,
    ): AuditLog {
        return AuditLog::create([
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_data' => $this->sanitize($before),
            'after_data' => $this->sanitize($after),
            'ip_address' => $ipAddress ?? app(Request::class)->ip(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $data
     * @return array<string, mixed>|null
     */
    private function sanitize(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        foreach (self::SENSITIVE_KEYS as $key) {
            unset($data[$key]);
        }

        return $data;
    }
}
