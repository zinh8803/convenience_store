<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Banner extends Model
{
    protected $table = 'banners';

    protected $with = ['imageLink'];

    public function imageLink(): HasOne
    {
        return $this->hasOne(ResourceLink::class);
    }

    protected $fillable = [
        'branch_id',
        'title',
        'target_url',
        'placement',
        'sort_order',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }
}
