<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchProduct extends Model
{
    protected $table = 'branch_products';

    protected $fillable = [
        'branch_id',
        'variant_id',
        'is_active',
        'safety_stock', 'reorder_point',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'reorder_point' => 'decimal:3',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
