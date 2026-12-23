<?php

namespace App\Services\Customer;

use Illuminate\Support\Carbon;

final class MobileQuote
{
    private static function signature(int $customer, array $data, int $until): string
    {
        return hash_hmac('sha256', json_encode([$customer, (int) $data['cart_id'], (int) $data['version'], $data['fulfillment_type'] ?? 'delivery', (int) ($data['address_id'] ?? 0), $data['coupon_code'] ?? null, (int) ($data['points'] ?? 0), (int) $data['expected_total_vnd'], $until], JSON_THROW_ON_ERROR), config('app.key'));
    }

    public static function issue(int $customer, string $cart, array $options, array $quote): string
    {
        $until = Carbon::parse($quote['expires_at'])->timestamp;

        return $until.'.'.self::signature($customer, ['cart_id' => $cart, 'version' => $quote['version'], 'expected_total_vnd' => $quote['grand_total_vnd']] + $options, $until);
    }

    public static function verify(int $customer, array $data): void
    {
        [$until,$digest] = array_pad(explode('.', $data['quote_token'], 2), 2, '');
        abort_unless(isset($data['version'],$data['expected_total_vnd']) && ctype_digit($until) && (int) $until > now()->timestamp && hash_equals(self::signature($customer, $data, (int) $until), $digest), 409, 'Báo giá hết hạn hoặc đã thay đổi. Hãy lấy lại báo giá.');
    }
}
