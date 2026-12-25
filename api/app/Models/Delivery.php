<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    protected $table = 'deliveries';

    protected $fillable = [
        'order_id',
        'status',
        'scheduled_at',
        'picked_up_at',
        'delivered_at',
        'failed_at',
        'failure_reason',
        'cod_expected_amount',
    ];

    protected function casts(): array
    {
        return [
            'offered_at' => 'datetime',
            'version' => 'integer',
            'shipper_shift_id' => 'integer',
            'scheduled_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'failed_at' => 'datetime',
            'cod_expected_amount' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class, 'delivery_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class, 'delivery_id');
    }

    public function codCollections(): HasMany
    {
        return $this->hasMany(CodCollection::class, 'delivery_id');
    }
}
