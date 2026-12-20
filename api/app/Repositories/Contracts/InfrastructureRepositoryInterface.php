<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\OutboxEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InfrastructureRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordAudit(array $attributes): AuditLog;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateAuditLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function listAppSettings(): Collection;

    public function upsertAppSetting(string $key, mixed $value, int $updatedBy): AppSetting;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function enqueueOutboxEvent(array $attributes): OutboxEvent;

    public function paginateUserNotifications(int $userId, int $perPage = 20): LengthAwarePaginator;

    public function markNotificationAsRead(int $userId, int|string $notificationId): Notification;
}
