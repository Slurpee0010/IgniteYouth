<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    public function record(
        ?User $user,
        string $action,
        string $event,
        ?Model $model = null,
        array $oldValues = [],
        array $newValues = [],
        array $metadata = [],
        ?string $description = null,
    ): AuditLog {
        /** @var Request|null $request */
        $request = app()->bound('request') ? request() : null;

        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'event' => $event,
            'description' => $description,
            'auditable_type' => $model?->getMorphClass(),
            'auditable_id' => $model?->getKey(),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'metadata' => $metadata ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
