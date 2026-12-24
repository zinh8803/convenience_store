<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
use App\Models\AccountChallenge;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Customer\AccountCodes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AccountSecurityController extends ApiController
{
    public function recover(Request $request, UserRepositoryInterface $users)
    {
        $data = $request->validate(['identifier' => 'required|string|max:190']);
        $user = $users->findByIdentifier($data['identifier']);
        if ($user?->status === 'active') {
            AccountCodes::issue($user, 'reset_password');
        }

        return $this->ok(['message' => 'Nếu có thông tin liên hệ đã xác minh, mã sẽ được gửi trong ít phút.']);
    }

    public function reset(Request $request, UserRepositoryInterface $users)
    {
        $data = $request->validate(['identifier' => 'required|string|max:190', 'otp' => 'required|string|digits:6', 'password' => 'required|string|min:8|max:128|confirmed']);
        $user = $users->findByIdentifier($data['identifier']);
        AccountCodes::confirm($user, 'reset_password', $data['otp'], function (User $fresh) use ($data) {
            $fresh->update(['password_hash' => $data['password']]);
            AccountChallenge::where('user_id', $fresh->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);
            foreach ($fresh->authSessions()->whereNull('revoked_at')->orderBy('id')->lockForUpdate()->get() as $session) {
                $session->update(['revoked_at' => now(), 'revoked_reason' => 'password_reset']);
                $session->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
                $session->pushDevices()->update(['disabled_at' => now()]);
            }
            DB::table('notifications')->insert(['user_id' => $fresh->id, 'type' => 'security', 'data' => '{}', 'title' => 'Đã đặt lại mật khẩu và đăng xuất tất cả thiết bị', 'created_at' => now(), 'updated_at' => now()]);
        });

        return $this->ok(['message' => 'Đã đặt lại mật khẩu. Vui lòng đăng nhập lại.']);
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['channel' => 'required|in:email,phone', 'otp' => 'sometimes|required|string|digits:6']);
        $purpose = 'verify_'.$data['channel'];
        if (! isset($data['otp'])) {
            AccountCodes::issue($request->user(), $purpose);

            return $this->ok(['message' => 'Mã xác minh có hiệu lực 5 phút.']);
        }
        AccountCodes::confirm($request->user(), $purpose, $data['otp'], fn (User $user) => $user->update([$data['channel'].'_verified_at' => now()]));

        return $this->ok(['message' => 'Đã xác minh.']);
    }
}
