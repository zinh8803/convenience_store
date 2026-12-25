<?php

use App\Models\BranchUser;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Admin\OrderManagementService;
use App\Services\Customer\AccountCodes;
use App\Services\Customer\OrderLoyalty;
use App\Services\PartnerPayments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('store:process', function () {
    $orders = app(OrderManagementService::class);
    Order::where('status', 'pending')->whereHas('payments', fn ($q) => $q->where('method', '<>', 'cod')->where('status', 'pending'))
        ->whereIn('id', DB::table('stock_reservations as r')->join('order_items as i', 'i.id', '=', 'r.order_item_id')
            ->where('r.status', 'active')->where('r.expires_at', '<=', now())->select('i.order_id'))
        ->eachById(function ($o) use ($orders) {
            DB::transaction(function () use ($orders, $o) {
                $order = Order::lockForUpdate()->findOrFail($o->id);
                if ($order->status !== 'pending' || $order->payments()->where('status', 'succeeded')->exists()) {
                    return;
                }
                $orders->transitionOrderStatus($order->id, 'cancelled', 'Hết hạn thanh toán', (int) $order->created_by);
                $order->payments()->where('status', 'pending')->update(['status' => 'expired']);
            });
        });
    DB::table('outbox_events')->where('status', 'pending')->where('aggregate_type', 'order')->where('available_at', '<=', now())
        ->eachById(function ($row) {
            try {
                DB::transaction(function () use ($row) {
                    $event = DB::table('outbox_events')->where('id', $row->id)->where('status', 'pending')->where('available_at', '<=', now())->lockForUpdate()->first();
                    if (! $event) {
                        return;
                    }
                    $order = Order::with('customer')->find($event->aggregate_id);
                    if (! $order) {
                        throw new RuntimeException('Không tìm thấy đơn của sự kiện '.$event->id);
                    }
                    $labels = ['placed' => 'đã đặt', 'confirmed' => 'đã xác nhận', 'preparing' => 'đang chuẩn bị', 'completed' => 'đã hoàn tất', 'cancelled' => 'đã hủy'];
                    $status = substr($event->event_type, 6);
                    if ($order?->customer?->user_id) {
                        Notification::create(['user_id' => $order->customer->user_id, 'type' => 'order',
                            'title' => 'Đơn '.$order->order_number.' '.($labels[$status] ?? $status), 'data' => ['order_id' => $order->id]]);
                    }
                    DB::table('outbox_events')->where('id', $row->id)->update(['status' => 'processed', 'processed_at' => now()]);
                });
            } catch (Throwable $error) {
                report($error);
                $attempt = $row->attempts + 1;
                DB::table('outbox_events')->where('id', $row->id)->where('status', 'pending')
                    ->where('attempts', $row->attempts)->update([
                        'attempts' => $attempt, 'status' => $attempt >= 5 ? 'failed' : 'pending',
                        'available_at' => now()->addMinutes(2 ** min(4, $attempt - 1)), 'updated_at' => now(),
                    ]);
            }
        });
});
Artisan::command('store:tiers', function () {
    Customer::eachById(fn ($customer) => app(OrderLoyalty::class)->tier($customer->id));
});
Artisan::command('store:dispatch-alerts', function () {
    Delivery::where('status', 'offered')->where('offered_at', '<=', now()->subMinutes(config('services.shipper.offer_minutes', 3)))->eachById(function ($row) {
        DB::transaction(function () use ($row) {
            $d = Delivery::where('status', 'offered')->where('version', $row->version)->lockForUpdate()->find($row->id);
            if (! $d) {
                return;
            }
            $key = "overdue:$d->id:$d->version";
            if ($d->events()->where('operation_key', $key)->exists()) {
                return;
            }
            $d->events()->create(['event_type' => 'overdue', 'operation_key' => $key, 'occurred_at' => now()]);
            foreach (BranchUser::onDuty()->where('branch_id', $d->order->branch_id)->whereHas('roles.permissions', fn ($q) => $q->where('permissions.code', 'admin.deliveries.assign'))->pluck('user_id') as $id) {
                Notification::create(['user_id' => $id, 'type' => 'delivery', 'title' => 'Chưa có người nhận đơn '.$d->order->order_number, 'data' => ['delivery_id' => $d->id]]);
            }
        });
    });
});
Schedule::command('store:dispatch-alerts')->everyMinute()->withoutOverlapping();
Schedule::command('store:process')->everyMinute()->withoutOverlapping();
Schedule::command('store:tiers')->daily()->withoutOverlapping();

Artisan::command('store:partner-refunds', function () {
    if (! Payment::simulatorEnabled()) {
        return;
    }
    Refund::where('status', 'pending')->whereHas('payment', fn ($q) => $q->whereIn('provider', PartnerPayments::CHANNELS))->eachById(function ($refund) {
        try {
            PartnerPayments::complete($refund->id);
        } catch (Throwable $e) {
            report($e);
            $this->error('Refund #'.$refund->id);
        }
    });
});
Schedule::command('store:partner-refunds')->everyMinute()->withoutOverlapping();

if (app()->environment('local', 'testing')) {
    Artisan::command('store:local-otp {identifier} {purpose}', function () {
        $user = app(UserRepositoryInterface::class)->findByIdentifier($this->argument('identifier'));
        $code = $user ? AccountCodes::preview($user, $this->argument('purpose')) : null;
        if (! $code) {
            $this->error('Không có mã còn hiệu lực.');

            return 1;
        }
        $this->line($code);

        return 0;
    })->purpose('Xem mã cục bộ cho verify_phone, verify_email, staff_login hoặc reset_password');
}
