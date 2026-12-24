<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\AccountChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class AccountCodes
{
    public static function local(): bool
    {
        return app()->environment('local', 'testing');
    }

    public static function needsStaffCode(User $user, string $channel): bool
    {
        return $channel !== 'customer_mobile'
            && (! self::local() || config('services.staff_otp'))
            && ($user->globalRoles()->where('roles.code', '!=', 'customer')->exists()
                || $user->branchUsers()->onDuty()->whereHas('roles')->exists());
    }

    public static function destination(User $user, string $purpose): ?string
    {
        return match ($purpose) {
            'verify_phone' => $user->phone,
            'verify_email' => $user->email,
            'reset_password' => $user->email_verified_at ? $user->email : ($user->phone_verified_at ? $user->phone : null),
            'staff_login' => $user->email ?: $user->phone,
            default => null,
        };
    }

    public static function issue(User $user, string $purpose): void
    {
        $destination = self::destination($user, $purpose);
        $mail = $destination && $destination === $user->email;
        if (! $destination || (! self::local() && (! $mail || in_array(config('mail.default'), ['log', 'array'], true)))) {
            if ($purpose === 'reset_password') {
                return;
            }
            abort(503, 'Chưa có kênh gửi mã cho tài khoản này.');
        }
        $limit = "account-send:$user->id:$purpose";
        if (! RateLimiter::attempt($limit, 3, fn () => true, 300)) {
            if ($purpose === 'reset_password') {
                return;
            }
            abort(429, 'Hãy chờ trước khi yêu cầu mã mới.');
        }
        $pin = (string) random_int(100000, 999999);
        $challenge = DB::transaction(function () use ($user, $purpose, $destination, $pin) {
            $fresh = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($fresh->status === 'active' && self::destination($fresh, $purpose) === $destination, 409);
            self::unused($user, $purpose)->update(['consumed_at' => now()]);

            return AccountChallenge::create([
                'user_id' => $user->id, 'purpose' => $purpose, 'destination' => $destination,
                'secret_hash' => Hash::make($pin), 'expires_at' => now()->addMinutes(5), 'attempt_count' => 0,
            ]);
        });

        if (self::local()) {
            Cache::put('account-preview:'.$challenge->id, Crypt::encryptString($pin), 300);

            return;
        }
        try {
            $sent = Mail::raw("Mã xác nhận FreshMart của bạn là $pin. Mã có hiệu lực 5 phút. Không cung cấp mã cho người khác.",
                fn ($message) => $message->to($destination)->subject('Xác nhận yêu cầu FreshMart'));
            if ($sent !== null) {
                return;
            }
        } catch (\Throwable $error) {
            // Mail transport errors can include the recipient or the message body.
            logger()->warning('Account code delivery failed', ['purpose' => $purpose, 'exception' => $error::class]);
        }

        $challenge->update(['consumed_at' => now()]);
        if ($purpose !== 'reset_password') {
            abort(503, 'Không gửi được mã xác nhận. Vui lòng thử lại sau.');
        }
    }

    private static function unused(User $user, string $purpose)
    {
        return AccountChallenge::where('user_id', $user->id)->where('purpose', $purpose)->whereNull('consumed_at');
    }

    public static function preview(User $user, string $purpose): ?string
    {
        abort_unless(self::local(), 403);
        $id = self::unused($user, $purpose)->where('expires_at', '>', now())->where('attempt_count', '<', 5)->latest('id')->value('id');
        $value = $id ? Cache::get('account-preview:'.$id) : null;

        return $value ? Crypt::decryptString($value) : null;
    }

    public static function confirm(?User $user, string $purpose, string $pin, callable $apply): void
    {
        $ok = $user && DB::transaction(function () use ($user, $purpose, $pin, $apply) {
            $fresh = User::lockForUpdate()->findOrFail($user->id);
            if ($fresh->status !== 'active') {
                return false;
            }
            $code = self::unused($fresh, $purpose)->latest('id')->lockForUpdate()->first();
            if (! $code || $code->expires_at->isPast() || $code->attempt_count >= 5
                || $code->destination !== self::destination($fresh, $purpose)) {
                return false;
            }
            if (! Hash::check($pin, $code->secret_hash)) {
                $code->increment('attempt_count');

                return false;
            }
            $code->update(['consumed_at' => now()]);
            $apply($fresh);

            return true;
        });
        if (! $ok) {
            throw ValidationException::withMessages(['otp' => ['Mã không đúng hoặc đã hết hạn.']]);
        }
    }
}
