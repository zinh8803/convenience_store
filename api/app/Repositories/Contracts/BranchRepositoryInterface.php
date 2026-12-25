<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\BranchDateOverride;
use App\Models\BranchSetting;
use App\Models\StockLocation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BranchRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateBranches(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function listActiveBranches(): Collection;

    /**
     * @param  array<int, array<string, mixed>>  $hours
     */
    public function replaceBusinessHours(int $branchId, array $hours): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertDateOverride(int $branchId, string $date, array $attributes): BranchDateOverride;

    public function listStockLocations(int $branchId): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createStockLocation(array $attributes): StockLocation;

    public function upsertBranchSetting(int $branchId, string $key, mixed $value, int $updatedBy): BranchSetting;
}
