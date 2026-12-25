<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Branch;
use App\Models\BranchBusinessHour;
use App\Models\BranchDateOverride;
use App\Models\BranchSetting;
use App\Models\StockLocation;
use App\Repositories\Contracts\BranchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BranchRepository extends BaseRepository implements BranchRepositoryInterface
{
    public function __construct(Branch $model)
    {
        parent::__construct($model);
    }

    public function paginateBranches(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()
            ->with(['businessHours', 'stockLocations'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = (string) $filters['q'];
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%"));
            })
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function listActiveBranches(): Collection
    {
        return $this->query()
            ->with(['businessHours', 'dateOverrides', 'settings'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
    }

    public function replaceBusinessHours(int $branchId, array $hours): Collection
    {
        BranchBusinessHour::query()->where('branch_id', $branchId)->delete();

        foreach ($hours as $window) {
            BranchBusinessHour::query()->create([
                'branch_id' => $branchId,
                'weekday' => (int) $window['weekday'],
                'opens_at' => $window['opens_at'],
                'closes_at' => $window['closes_at'],
                'closes_next_day' => (bool) ($window['closes_next_day'] ?? false),
            ]);
        }

        return BranchBusinessHour::query()
            ->where('branch_id', $branchId)
            ->orderBy('weekday')
            ->orderBy('opens_at')
            ->get();
    }

    public function upsertDateOverride(int $branchId, string $date, array $attributes): BranchDateOverride
    {
        return BranchDateOverride::query()->updateOrCreate(
            ['branch_id' => $branchId, 'date' => $date],
            $attributes
        );
    }

    public function listStockLocations(int $branchId): Collection
    {
        return StockLocation::query()
            ->where('branch_id', $branchId)
            ->orderBy('code')
            ->get();
    }

    public function createStockLocation(array $attributes): StockLocation
    {
        return StockLocation::query()->create($attributes);
    }

    public function upsertBranchSetting(int $branchId, string $key, mixed $value, int $updatedBy): BranchSetting
    {
        return BranchSetting::query()->updateOrCreate(
            ['branch_id' => $branchId, 'key' => $key],
            ['value_json' => $value, 'updated_by' => $updatedBy]
        );
    }
}
