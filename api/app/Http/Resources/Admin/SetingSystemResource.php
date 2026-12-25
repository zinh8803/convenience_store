<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\SetingSystem
 */
class SetingSystemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'key' => $this->key,
            'value' => $this->value,
            'group' => $this->group,
            'description' => $this->description,
            'updated_by' => $this->updated_by !== null ? (string) $this->updated_by : null,
            'updater' => $this->whenLoaded('updater', fn () => $this->updater ? [
                'id' => (string) $this->updater->id,
                'name' => $this->updater->name,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
