<?php

namespace App\Support\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    public function log(
        string $action,
        ?User $actor = null,
        ?Model $subject = null,
        ?Request $request = null,
        array $metadata = [],
        array $oldValues = [],
        array $newValues = [],
        ?int $institutionId = null,
        ?int $branchId = null,
        string $severity = 'info',
    ): AuditLog {
        $requestId = $request?->headers->get('X-Request-ID');

        return AuditLog::create([
            'user_id' => $actor?->getKey(),
            'institution_id' => $institutionId,
            'branch_id' => $branchId,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject && is_numeric($subject->getKey()) ? (int) $subject->getKey() : null,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'severity' => $severity,
            'request_id' => is_string($requestId) ? $requestId : null,
            'route' => $request?->path(),
            'method' => $request?->method(),
            'metadata' => $metadata ?: null,
        ]);
    }
}
