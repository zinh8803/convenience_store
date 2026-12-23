<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\Order;
use App\Models\OrderReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderLoyalty
{
    private function account(int $customer): object
    {
        DB::table('loyalty_accounts')->insertOrIgnore(['customer_id' => $customer, 'points_balance' => 0, 'reserved_points' => 0, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('loyalty_accounts')->where('customer_id', $customer)->lockForUpdate()->firstOrFail();
    }

    public function reserve(int $customer, int $user, int $cart, array $data): int
    {
        $points = (int) ($data['points'] ?? 0);
        if ($points) {
            $challenge = DB::table('account_challenges')->where('user_id', $user)->where('purpose', 'redeem')
                ->where('destination', "$cart:$points")->whereNull('consumed_at')->where('expires_at', '>', now())
                ->latest('id')->lockForUpdate()->first();
            if (! $challenge || ! password_verify((string) ($data['otp'] ?? ''), $challenge->secret_hash)) {
                throw ValidationException::withMessages(['otp' => ['Mã xác nhận không đúng hoặc đã hết hạn.']]);
            }
            DB::table('account_challenges')->where('id', $challenge->id)->update(['consumed_at' => now()]);
            $account = $this->account($customer);
            abort_if($account->points_balance - $account->reserved_points < $points, 409, 'Không đủ điểm khả dụng.');
            DB::table('loyalty_accounts')->where('id', $account->id)->increment('reserved_points', $points);
        }
        return $this->earnRate($customer);
    }

    public function earnRate(int $customer): int
    {
        $rank = DB::table('customer_memberships as m')->join('membership_tiers as t', 'm.membership_tier_id', '=', 't.id')
            ->where('m.customer_id', $customer)->value('t.rank');

        return max(1, min(3, (int) $rank));
    }

    private function entry(object $account, Order $order, string $type, int $points, ?int $refund = null): void
    {
        if (! $points) {
            return;
        }
        DB::table('loyalty_entries')->insert(['loyalty_account_id' => $account->id, 'order_id' => $order->id, 'refund_id' => $refund,
            'type' => $type, 'points_delta' => $points, 'operation_key' => "web:$order->id:$type:$refund", 'occurred_at' => now(), 'created_at' => now()]);
        DB::table('loyalty_accounts')->where('id', $account->id)->increment('points_balance', $points);
    }

    public function finish(Order $order, bool $completed): void
    {
        if (! $order->customer_id || ! $order->earn_rate) {
            return;
        }
        $account = $this->account($order->customer_id);
        $points = (int) $order->redeemed_points;
        if ($points) {
            DB::table('loyalty_accounts')->where('id', $account->id)->decrement('reserved_points', $points);
        }
        if ($completed) {
            $this->entry($account, $order, 'redeem', -$points);
            $this->entry($account, $order, 'earn', intdiv(($order->grand_total - $order->shipping_fee) * $order->earn_rate, 50000));
            $this->tier($order->customer_id);
        }
    }

    public function refund(OrderReturn $return, int $refundId): void
    {
        $order = $return->order;
        if (! $order->earn_rate) {
            return;
        }
        $account = $this->account($order->customer_id);
        $restored = 0;
        foreach ($return->items as $line) {
            $item = $line->orderItem;
            $prior = DB::table('return_items as i')->join('refunds as f', 'f.return_id', '=', 'i.return_id')
                ->where('i.order_item_id', $item->id)->where('f.status', 'succeeded')->where('f.id', '<>', $refundId)->sum('i.quantity');
            $restored += (int) floor($item->points_used * ($prior + $line->quantity) / $item->quantity) - (int) floor($item->points_used * $prior / $item->quantity);
        }
        $this->entry($account, $order, 'restore', $restored, $refundId);
        $paid = DB::table('refunds as r')->join('payments as p', 'p.id', '=', 'r.payment_id')->where('p.order_id', $order->id)->where('r.status', 'succeeded')->sum('r.amount');
        $earned = DB::table('loyalty_entries')->where('order_id', $order->id)->whereIn('type', ['earn', 'reverse'])->sum('points_delta');
        $due = intdiv(max(0, $order->grand_total - $order->shipping_fee - $paid) * $order->earn_rate, 50000);
        $this->entry($account, $order, 'reverse', min(0, $due - $earned), $refundId);
        $this->tier($order->customer_id);
    }

    public function tier(int $customer): void
    {
        $since = now()->subYear();
        $orders = DB::table('orders')->where('customer_id', $customer)->where('status', 'completed')->where('placed_at', '>=', $since);
        $refunds = DB::table('refunds as r')->join('payments as p', 'r.payment_id', '=', 'p.id')->whereIn('p.order_id', (clone $orders)->select('id'))->where('r.status', 'succeeded')->sum('r.amount');
        $spend = max(0, (int) $orders->sum(DB::raw('grand_total - shipping_fee')) - $refunds);
        $tier = DB::table('membership_tiers')->where('status', 'active')->where('minimum_qualified_spend', '<=', $spend)->orderByDesc('minimum_qualified_spend')->first();
        if ($tier) {
            DB::table('customer_memberships')->updateOrInsert(['customer_id' => $customer], ['membership_tier_id' => $tier->id, 'qualified_spend' => $spend, 'period_start' => $since->toDateString(), 'period_end' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
