<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class AccountAuditService
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function record(
        ?User $actor,
        string $action,
        Model $entity,
        array $details = [],
        ?string $classification = null,
    ): AuditLog {
        if ($classification !== null && ! array_key_exists($classification, AuditLog::CLASSIFICATIONS)) {
            throw new InvalidArgumentException('La classification du journal est invalide.');
        }

        if ($classification !== null && $actor === null) {
            throw new InvalidArgumentException('Une entrée classée doit avoir un administrateur associé.');
        }

        return AuditLog::query()->create([
            'actor_id' => $actor?->id,
            'classification' => $classification,
            'action' => $action,
            'entity_type' => class_basename($entity),
            'entity_id' => $entity->getKey(),
            'description' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
