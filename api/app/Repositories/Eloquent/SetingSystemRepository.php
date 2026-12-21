<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\SetingSystem;
use App\Repositories\Contracts\SetingSystemRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class SetingSystemRepository extends BaseRepository implements SetingSystemRepositoryInterface
{
    public function __construct(SetingSystem $model)
    {
        parent::__construct($model);
    }

    public function listAll(?string $group = null): Collection
    {
        return $this->query()
            ->when($group !== null && $group !== '', fn ($q) => $q->where('group', $group))
            ->orderBy('group')
            ->orderBy('key')
            ->get();
    }

    public function findByKey(string $key): ?SetingSystem
    {
        return $this->query()->where('key', $key)->first();
    }

    public function upsertByKey(string $key, array $attributes): SetingSystem
    {
        return $this->query()->updateOrCreate(
            ['key' => $key],
            $attributes
        );
    }

    public function deleteByKey(string $key): bool
    {
        return $this->query()->where('key', $key)->delete() > 0;
    }
}
