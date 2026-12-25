<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\SetingSystem;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\SetingSystemRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SetingSystemService
{
    private const CACHE_PREFIX = 'seting_system:';

    private const CACHE_ALL_KEY = 'seting_system:__all__';

    public function __construct(
        private readonly SetingSystemRepositoryInterface $settings,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    public function listAll(?string $group = null): Collection
    {
        return $this->settings->listAll($group);
    }

    /**
     * Đọc cấu hình theo luồng:
     * 1. Đọc từ Cache.
     * 2. Nếu Cache không có -> đọc từ DB, nếu DB có thì lưu vào Cache rồi trả về.
     * 3. Nếu DB cũng không có -> lưu giá trị mặc định vào DB và Cache rồi trả về.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(string $key, mixed $default = null, array $attributes = []): mixed
    {
        $normalizedKey = $this->normalizeKey($key);
        $cacheKey = $this->cacheKey($normalizedKey);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $record = $this->settings->findByKey($normalizedKey);

        if ($record !== null) {
            Cache::forever($cacheKey, $record->value);

            return $record->value;
        }

        try {
            $created = $this->settings->upsertByKey($normalizedKey, [
                'value' => $default,
                'group' => $attributes['group'] ?? 'general',
                'description' => $attributes['description'] ?? null,
                'updated_by' => $attributes['updated_by'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException) {
            $created = $this->settings->findByKey($normalizedKey);
        }

        $value = $created?->value ?? $default;
        Cache::forever($cacheKey, $value);
        Cache::forget(self::CACHE_ALL_KEY);

        return $value;
    }

    /**
     * Thêm hoặc cập nhật cấu hình: lưu đồng thời vào DB và Cache.
     */
    public function set(
        string $key,
        mixed $value,
        ?string $group = 'general',
        ?string $description = null,
        ?int $updatedBy = null
    ): SetingSystem {
        $normalizedKey = $this->normalizeKey($key);

        return DB::transaction(function () use ($normalizedKey, $value, $group, $description, $updatedBy): SetingSystem {
            $existing = $this->settings->findByKey($normalizedKey);
            $before = $existing?->toArray();

            $payload = [
                'value' => $value,
                'group' => $group ?? ($existing?->group ?? 'general'),
                'updated_by' => $updatedBy,
            ];

            if ($description !== null || $existing === null) {
                $payload['description'] = $description;
            }

            $record = $this->settings->upsertByKey($normalizedKey, $payload);

            Cache::forever($this->cacheKey($normalizedKey), $record->value);
            Cache::forget(self::CACHE_ALL_KEY);

            $this->infrastructure->recordAudit([
                'actor_id' => $updatedBy,
                'branch_id' => null,
                'action' => $existing === null ? 'seting_system.created' : 'seting_system.updated',
                'entity_type' => 'seting_system',
                'entity_id' => (string) $record->id,
                'before_json' => $before,
                'after_json' => $record->toArray(),
                'occurred_at' => now(),
            ]);

            return $record->load('updater');
        });
    }

    public function delete(string $key, ?int $actorId = null): bool
    {
        $normalizedKey = $this->normalizeKey($key);

        return DB::transaction(function () use ($normalizedKey, $actorId): bool {
            $existing = $this->settings->findByKey($normalizedKey);
            $deleted = $this->settings->deleteByKey($normalizedKey);

            Cache::forget($this->cacheKey($normalizedKey));
            Cache::forget(self::CACHE_ALL_KEY);

            if ($deleted && $existing !== null) {
                $this->infrastructure->recordAudit([
                    'actor_id' => $actorId,
                    'branch_id' => null,
                    'action' => 'seting_system.deleted',
                    'entity_type' => 'seting_system',
                    'entity_id' => (string) $existing->id,
                    'before_json' => $existing->toArray(),
                    'after_json' => null,
                    'occurred_at' => now(),
                ]);
            }

            return $deleted;
        });
    }

    private function normalizeKey(string $key): string
    {
        return trim($key);
    }

    private function cacheKey(string $normalizedKey): string
    {
        return self::CACHE_PREFIX . $normalizedKey;
    }
}
