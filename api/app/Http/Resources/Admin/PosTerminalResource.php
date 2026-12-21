<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PosTerminal
 */
class PosTerminalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'branch_id' => (string) $this->branch_id,
            'code' => $this->code,
            'name' => $this->name,
            'device_identifier' => $this->device_identifier,
            'status' => $this->status,
            'registered_at' => $this->registered_at?->toIso8601String(),
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'branch' => $this->whenLoaded('branch', fn () => [
                'id' => (string) $this->branch->id,
                'code' => $this->branch->code,
                'name' => $this->branch->name,
            ]),
        ];
    }
}
