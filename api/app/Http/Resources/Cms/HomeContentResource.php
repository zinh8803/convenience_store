<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Http\Resources\Customer\StorefrontCategoryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HomeContentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'banners' => BannerResource::collection($this->resource['banners']),
            'latest_posts' => PostResource::collection($this->resource['latest_posts']),
            'categories' => StorefrontCategoryResource::collection($this->resource['categories']),
        ];
    }
}
