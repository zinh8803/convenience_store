<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Branch;
use App\Models\BranchDateOverride;
use App\Models\BranchSetting;
use App\Models\StockLocation;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BranchManagementService
{
    public function __construct(
        private readonly BranchRepositoryInterface $branches,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateBranches(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->branches->paginateBranches($filters, $perPage);
    }

    public function getBranch(int|string $branchId): Branch
    {
        /** @var Branch $branch */
        $branch = $this->branches->findOrFail($branchId, ['businessHours', 'dateOverrides', 'stockLocations', 'settings']);

        return $branch;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBranch(array $data, ?int $actorId = null): Branch
    {
        return DB::transaction(function () use ($data, $actorId): Branch {
            /** @var Branch $branch */
            $branch = $this->branches->create([
                'code' => strtoupper(trim((string) $data['code'])),
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'timezone' => $data['timezone'] ?? 'Asia/Ho_Chi_Minh',
                'status' => $data['status'] ?? 'active',
            ]);

            $this->branches->createStockLocation([
                'branch_id' => $branch->id,
                'code' => 'SELL',
                'name' => 'Kho bán hàng',
                'type' => 'sales',
                'is_sellable' => true,
                'status' => 'active',
            ]);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => $branch->id,
                'action' => 'branch.created',
                'entity_type' => 'branch',
                'entity_id' => (string) $branch->id,
                'before_json' => null,
                'after_json' => $branch->toArray(),
                'occurred_at' => now(),
            ]);

            return $branch->load(['businessHours', 'stockLocations']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBranch(int|string $branchId, array $data, ?int $actorId = null): Branch
    {
        return DB::transaction(function () use ($branchId, $data, $actorId): Branch {
            /** @var Branch $before */
            $before = $this->branches->findOrFail($branchId, [], true);
            $beforeSnapshot = $before->toArray();

            /** @var Branch $updated */
            $updated = $this->branches->update($before, $data);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => $updated->id,
                'action' => 'branch.updated',
                'entity_type' => 'branch',
                'entity_id' => (string) $updated->id,
                'before_json' => $beforeSnapshot,
                'after_json' => $updated->toArray(),
                'occurred_at' => now(),
            ]);

            return $updated->load(['businessHours', 'dateOverrides', 'stockLocations', 'settings']);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $hours
     */
    public function updateBusinessHours(int|string $branchId, array $hours, ?int $actorId = null): Collection
    {
        return DB::transaction(function () use ($branchId, $hours, $actorId): Collection {
            /** @var Branch $branch */
            $branch = $this->branches->findOrFail($branchId, [], true);
            $saved = $this->branches->replaceBusinessHours($branch->id, $hours);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => $branch->id,
                'action' => 'branch.business_hours_updated',
                'entity_type' => 'branch',
                'entity_id' => (string) $branch->id,
                'before_json' => null,
                'after_json' => ['windows_count' => $saved->count()],
                'occurred_at' => now(),
            ]);

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveDateOverride(int|string $branchId, array $data, ?int $actorId = null): BranchDateOverride
    {
        return DB::transaction(function () use ($branchId, $data, $actorId): BranchDateOverride {
            /** @var Branch $branch */
            $branch = $this->branches->findOrFail($branchId, [], true);

            $override = $this->branches->upsertDateOverride($branch->id, (string) $data['date'], [
                'is_closed' => (bool) $data['is_closed'],
                'opening_windows_json' => $data['opening_windows_json'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            $this->infrastructure->recordAudit([
                'actor_id' => $actorId,
                'branch_id' => $branch->id,
                'action' => 'branch.date_override_saved',
                'entity_type' => 'branch_date_override',
                'entity_id' => (string) $override->id,
                'before_json' => null,
                'after_json' => $override->toArray(),
                'occurred_at' => now(),
            ]);

            return $override;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createStockLocation(int|string $branchId, array $data): StockLocation
    {
        /** @var Branch $branch */
        $branch = $this->branches->findOrFail($branchId);
        $type = (string) $data['type'];

        return $this->branches->createStockLocation([
            'branch_id' => $branch->id,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => $data['name'],
            'type' => $type,
            'is_sellable' => $type === 'sales' ? (bool) ($data['is_sellable'] ?? true) : false,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    public function upsertBranchSetting(int|string $branchId, string $key, mixed $value, int $updatedBy): BranchSetting
    {
        /** @var Branch $branch */
        $branch = $this->branches->findOrFail($branchId);

        return $this->branches->upsertBranchSetting($branch->id, $key, $value, $updatedBy);
    }
}
