<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\AuditLog
 */
class AuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'actor_id' => $this->actor_id !== null ? (string) $this->actor_id : null,
            'branch_id' => $this->branch_id !== null ? (string) $this->branch_id : null,
            'action' => $this->action,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'before_json' => $this->before_json,
            'after_json' => $this->after_json,
            'request_id' => $this->request_id,
            'ip_address' => $this->ip_address,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
            'actor' => $this->whenLoaded('actor', fn () => $this->actor ? [
                'id' => (string) $this->actor->id,
                'name' => $this->actor->name,
            ] : null),
            'branch' => $this->whenLoaded('branch', fn () => $this->branch ? [
                'id' => (string) $this->branch->id,
                'code' => $this->branch->code,
                'name' => $this->branch->name,
            ] : null),
        ];
    }
}
