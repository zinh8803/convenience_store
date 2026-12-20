<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\BaseRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRepository implements BaseRepositoryInterface
{
    public function __construct(protected readonly Model $model) {}

    public function query(): Builder
    {
        return $this->model->newQuery();
    }

    public function all(array $columns = ['*'], array $relations = []): Collection
    {
        return $this->query()->with($relations)->get($columns);
    }

    public function paginate(int $perPage = 20, array $relations = [], array $columns = ['*']): LengthAwarePaginator
    {
        return $this->query()->with($relations)->latest('id')->paginate($perPage, $columns);
    }

    public function findById(int|string $id, array $relations = [], bool $lockForUpdate = false): ?Model
    {
        $query = $this->query()->with($relations);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->find($id);
    }

    public function findOrFail(int|string $id, array $relations = [], bool $lockForUpdate = false): Model
    {
        $query = $this->query()->with($relations);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }

    public function create(array $attributes): Model
    {
        return $this->query()->create($attributes);
    }

    public function update(Model|int|string $modelOrId, array $attributes): Model
    {
        $record = $modelOrId instanceof Model ? $modelOrId : $this->findOrFail($modelOrId);
        $record->fill($attributes);
        $record->save();

        return $record->refresh();
    }

    public function delete(Model|int|string $modelOrId): bool
    {
        $record = $modelOrId instanceof Model ? $modelOrId : $this->findOrFail($modelOrId);

        return (bool) $record->delete();
    }
}
