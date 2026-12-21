<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SetingSystem;
use Illuminate\Database\Eloquent\Collection;

interface SetingSystemRepositoryInterface extends BaseRepositoryInterface
{
    public function listAll(?string $group = null): Collection;

    public function findByKey(string $key): ?SetingSystem;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByKey(string $key, array $attributes): SetingSystem;

    public function deleteByKey(string $key): bool;
}
