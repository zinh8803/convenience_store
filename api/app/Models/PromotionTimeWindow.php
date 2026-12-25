<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionTimeWindow extends Model
{
    protected $table = 'promotion_time_windows';

    protected $fillable = [
        'promotion_id',
        'weekday',
        'starts_at_local',
        'ends_at_local',
        'ends_next_day',
    ];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'ends_next_day' => 'boolean',
        ];
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class, 'promotion_id');
    }
}
