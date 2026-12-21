<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImageResource extends Model
{
    protected $table = 'resources';

    protected $fillable = ['file_path', 'path_hash', 'mime_type', 'size_bytes'];

    protected $hidden = ['path_hash'];

    public function links(): HasMany
    {
        return $this->hasMany(ResourceLink::class, 'resource_id');
    }

    public static function forPath(string $path, array $metadata = []): self
    {
        return self::firstOrCreate(['path_hash' => hash('sha256', $path)], ['file_path' => $path] + $metadata);
    }
}
