<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class OrderSupportRequest extends Model
{
    protected $fillable = ['message', 'reply', 'answered_by'];

    protected $hidden = ['answered_by'];
}
