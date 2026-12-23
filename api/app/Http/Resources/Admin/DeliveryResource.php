<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Delivery
 */
class DeliveryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'version' => $this->version, 'shipper_shift_id' => $this->shipper_shift_id,
            'overdue' => $this->status === 'offered' && $this->offered_at <= now()->subMinutes(config('services.shipper.offer_minutes', 3)),
            'can_deliver' => ! $this->shipper_shift_id && $this->whenLoaded('assignments', fn () => $this->assignments->contains(fn ($s) => ! $s->ended_at && $s->branchUser?->user_id == $request->user()->id)),
            'order_id' => (string) $this->order_id,
            'status' => $this->status,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'picked_up_at' => $this->picked_up_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'failed_at' => $this->failed_at?->toIso8601String(),
            'failure_reason' => $this->failure_reason,
            'cod_expected_amount_vnd' => $this->cod_expected_amount,
            'order' => $this->whenLoaded('order'),
            'assignments' => $this->whenLoaded('assignments'),
            'events' => $this->whenLoaded('events'),
            'cod_collections' => $this->whenLoaded('codCollections'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
