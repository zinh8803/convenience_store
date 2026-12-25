<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchDateOverride extends Model
{
    protected $table = 'branch_date_overrides';

    protected $fillable = [
        'branch_id',
        'date',
        'is_closed',
        'opening_windows_json',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_closed' => 'boolean',
            'opening_windows_json' => 'array',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
