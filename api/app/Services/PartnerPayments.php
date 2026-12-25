<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Refund;
use App\Services\Customer\OrderLoyalty;
use Illuminate\Support\Facades\DB;

final class PartnerPayments
{
    public const CHANNELS = ['momo', 'zalopay', 'bank_sandbox', 'card_sandbox'];

    public static function enabled(int $branch): array
    {
        return Payment::simulatorEnabled() ? DB::table('partner_channels')->where('branch_id', $branch)->where('enabled', true)->pluck('provider')->intersect(self::CHANNELS)->values()->all() : [];
    }

    public static function accepts(int $branch, ?string $provider): bool
    {
        if (! Payment::simulatorEnabled()) {
            return false;
        }
        if ($provider === 'local_simulator') {
            return true;
        }

        return in_array($provider, self::CHANNELS, true) && DB::table('partner_channels')->where('branch_id', $branch)->where('provider', $provider)->lockForUpdate()->value('enabled');
    }

    public static function record(int $branch, string $provider, string $kind, string $reference, int $amount, ?int $expected, int $actor, ?string $issue, int $fee = 0, ?int $batch = null): void
    {
        DB::table('partner_entries')->insert(['branch_id' => $branch, 'provider' => $provider, 'kind' => $kind, 'reference' => $reference, 'amount' => $amount, 'expected' => $expected, 'owner_id' => $issue ? $actor : null, 'issue' => $issue, 'fee' => $fee, 'batch_id' => $batch, 'created_at' => now(), 'updated_at' => now()]);
    }

    public static function complete(int $id): void
    {
        abort_unless(Payment::simulatorEnabled(), 403);
        DB::transaction(function () use ($id) {
            $refund = Refund::lockForUpdate()->findOrFail($id);
            if ($refund->status !== 'pending' || ! in_array($refund->payment->provider, self::CHANNELS, true)) {
                return;
            }
            $refund->update(['status' => 'succeeded', 'completed_at' => now()]);
            if ($refund->return_id) {
                app(OrderLoyalty::class)->refund($refund->orderReturn,$refund->id);
            }
        });
    }
}
