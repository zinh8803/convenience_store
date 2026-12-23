<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class StockTransferEvent extends Model
{
    protected $fillable = ['actor_id', 'kind', 'details', 'inventory_document_id', 'note'];

    protected function casts(): array
    {
        return ['details' => 'array', 'actor_id' => 'integer'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
