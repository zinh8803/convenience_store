<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Banner
 */
class BannerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'branch_id' => $this->branch_id ? (string) $this->branch_id : null,
            'title' => $this->title,
            'resource_id' => $this->imageLink ? (string) $this->imageLink->resource_id : null,
            'image_path' => $this->imageLink?->file_path,
            'target_url' => $this->target_url,
            'placement' => $this->placement,
            'sort_order' => $this->sort_order,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
