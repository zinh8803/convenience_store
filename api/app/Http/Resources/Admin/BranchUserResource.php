<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\BranchUser
 */
class BranchUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'branch_id' => (string) $this->branch_id,
            'user_id' => (string) $this->user_id,
            'employee_code' => $this->employee_code,
            'status' => $this->status,
            'joined_at' => $this->joined_at?->toIso8601String(),
            'left_at' => $this->left_at?->toIso8601String(),
            'branch' => $this->whenLoaded('branch', fn () => [
                'id' => (string) $this->branch->id,
                'code' => $this->branch->code,
                'name' => $this->branch->name,
            ]),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => (string) $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
            ]),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
        ];
    }
}
