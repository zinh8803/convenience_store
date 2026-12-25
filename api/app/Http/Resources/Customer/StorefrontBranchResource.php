<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Models\Branch;
use App\Models\Payment;
use App\Services\PartnerPayments;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Branch
 */
class StorefrontBranchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'phone' => $this->phone,
            'address' => $this->address,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'timezone' => $this->timezone,
            'fee_vnd' => $this->fee_vnd,
            'partner_methods' => PartnerPayments::enabled((int) $this->id),
            'simulator_enabled' => Payment::simulatorEnabled(),
            'online_enabled' => $this->status === 'active',
            'distance_km' => $this->getAttribute('distance_km'),
            'business_hours' => $this->whenLoaded('businessHours', fn () => $this->businessHours->map(fn ($h) => [
                'weekday' => $h->weekday,
                'opens_at' => $h->opens_at,
                'closes_at' => $h->closes_at,
                'closes_next_day' => $h->closes_next_day,
            ])),
        ];
    }
}
