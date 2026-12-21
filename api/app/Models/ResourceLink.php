<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResourceLink extends Model
{
    protected $with = ['resource'];

    protected $hidden = ['resource'];

    protected $appends = ['file_path'];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(ImageResource::class);
    }

    public function getFilePathAttribute(): string
    {
        return $this->resource->file_path;
    }

    protected $fillable = [
        'product_id',
        'variant_id',
        'resource_id',
        'alt_text',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function banner(): BelongsTo
    {
        return $this->belongsTo(Banner::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
