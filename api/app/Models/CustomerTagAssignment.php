<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CustomerTagAssignment extends Pivot
{
    protected $table = 'customer_tag_assignments';

    public $incrementing = false;

    public $timestamps = true;

    protected $fillable = [
        'customer_id',
        'customer_tag_id',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(CustomerTag::class, 'customer_tag_id');
    }
}
