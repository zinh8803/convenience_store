<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface BaseRepositoryInterface
{
    public function query(): Builder;

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $relations
     */
    public function all(array $columns = ['*'], array $relations = []): Collection;

    /**
     * @param  array<int, string>  $relations
     * @param  array<int, string>  $columns
     */
    public function paginate(int $perPage = 20, array $relations = [], array $columns = ['*']): LengthAwarePaginator;

    /**
     * @param  array<int, string>  $relations
     */
    public function findById(int|string $id, array $relations = [], bool $lockForUpdate = false): ?Model;

    /**
     * @param  array<int, string>  $relations
     */
    public function findOrFail(int|string $id, array $relations = [], bool $lockForUpdate = false): Model;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Model;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Model|int|string $modelOrId, array $attributes): Model;

    public function delete(Model|int|string $modelOrId): bool;
}
