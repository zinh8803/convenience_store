<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CustomerTag extends Model
{
    protected $table = 'customer_tags';

    protected $fillable = [
        'name',
        'color',
    ];

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_tag_assignments', 'customer_tag_id', 'customer_id')
            ->using(CustomerTagAssignment::class)
            ->withTimestamps();
    }
}
