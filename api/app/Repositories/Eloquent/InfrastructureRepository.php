<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\OutboxEvent;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class InfrastructureRepository extends BaseRepository implements InfrastructureRepositoryInterface
{
    public function __construct(AuditLog $model)
    {
        parent::__construct($model);
    }

    public function recordAudit(array $attributes): AuditLog
    {
        return AuditLog::query()->create($attributes);
    }

    public function paginateAuditLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with(['actor', 'branch'])
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when(! empty($filters['actor_id']), fn ($q) => $q->where('actor_id', (int) $filters['actor_id']))
            ->when(! empty($filters['entity_type']), fn ($q) => $q->where('entity_type', $filters['entity_type']))
            ->when(! empty($filters['action']), fn ($q) => $q->where('action', $filters['action']))
            ->orderByDesc('occurred_at')
            ->paginate($perPage);
    }

    public function listAppSettings(): Collection
    {
        return AppSetting::query()->orderBy('key')->get();
    }

    public function upsertAppSetting(string $key, mixed $value, int $updatedBy): AppSetting
    {
        return AppSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value_json' => $value, 'updated_by' => $updatedBy]
        );
    }

    public function enqueueOutboxEvent(array $attributes): OutboxEvent
    {
        return OutboxEvent::query()->create($attributes);
    }

    public function paginateUserNotifications(int $userId, int $perPage = 20): LengthAwarePaginator
    {
        $prefs = DB::table('customer_notification_preferences')->where('user_id', $userId)->first();

        return Notification::query()
            ->where('user_id', $userId)
            ->when(! ($prefs->marketing ?? false), fn ($q) => $q->whereNotIn('type', ['marketing', 'promotion']))
            ->when(! ($prefs->transactions ?? true), fn ($q) => $q->whereNotIn('type', ['order', 'payment', 'refund', 'order_delivery']))
            ->latest('created_at')
            ->paginate($perPage);
    }

    public function markNotificationAsRead(int $userId, int|string $notificationId): Notification
    {
        $notification = Notification::query()
            ->where('user_id', $userId)
            ->findOrFail($notificationId);

        if ($notification->read_at === null) {
            $notification->fill(['read_at' => now()])->save();
        }

        return $notification->refresh();
    }
}
