<?php

namespace App\Services\Master;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

abstract class BaseMasterService
{
    public function __construct(protected readonly AuditLogger $auditLogger) {}

    /**
     * Prevent setting parent_id to self or any descendant node.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function ensureNoHierarchyCycle(
        string $modelClass,
        int $currentId,
        ?int $parentId,
        string $field = 'parent_id',
    ): void {
        if ($parentId === null) {
            return;
        }

        if ($parentId === $currentId) {
            throw ValidationException::withMessages([
                $field => 'Parent tidak boleh merujuk ke dirinya sendiri.',
            ]);
        }

        $cursor = $parentId;
        $visited = [];

        while ($cursor !== null && ! in_array($cursor, $visited, true)) {
            $visited[] = $cursor;
            $nextParent = $modelClass::withTrashed()->whereKey($cursor)->value($field);

            if ($nextParent === $currentId) {
                throw ValidationException::withMessages([
                    $field => 'Parent tidak boleh membentuk siklus hierarki.',
                ]);
            }

            $cursor = $nextParent !== null ? (int) $nextParent : null;
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    protected function audit(
        string $action,
        Model $model,
        ?User $actor,
        ?array $before = null,
        ?array $after = null,
    ): void {
        $this->auditLogger->log(
            action: $action,
            entityType: $model->getTable(),
            entityId: (int) $model->getKey(),
            actor: $actor,
            before: $before,
            after: $after,
        );
    }
}
