<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Customer\AccountCodes;
use Database\Seeders\BranchStaffSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\StoreSampleTestCase;

class AccountSecurityTest extends StoreSampleTestCase
{
    public function test_verified_contact_resets_password_and_revokes_sessions(): void
    {
        $this->login('khach');
        $user = User::where('email', 'khach@freshmart.test')->firstOrFail();
        $user->update(['email_verified_at' => null, 'phone_verified_at' => null]);
        $data = ['identifier' => $user->email];
        $this->postJson('/api/v1/auth/recover', $data)->assertOk();
        $this->assertNull(AccountCodes::preview($user, 'reset_password'));
        foreach (['phone', 'email'] as $channel) {
            $this->postJson('/api/v1/me/verify', compact('channel'))->assertOk()->assertJsonMissingPath('data.local_code');
            $code = AccountCodes::preview($user, 'verify_'.$channel);
            $this->assertNotNull($code);
            $this->postJson('/api/v1/me/verify', ['channel' => $channel, 'otp' => $code])->assertOk();
            $this->assertNull(AccountCodes::preview($user, 'verify_'.$channel));
            $this->getJson('/api/v1/me')->assertJsonPath('data.'.$channel.'_verified', true);
        }
        $this->postJson('/api/v1/auth/recover', $data)->assertOk();
        $pin = AccountCodes::preview($user, 'reset_password');
        $password = Str::random(20);
        $request = $data + ['password' => $password, 'password_confirmation' => $password, 'otp' => $pin];
        $this->postJson('/api/v1/auth/reset', $request)->assertOk();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertFalse($user->authSessions()->whereNull('revoked_at')->exists());
        $this->postJson('/api/v1/auth/reset', $request)->assertUnprocessable();
        $this->postJson('/api/v1/auth/mobile/login', $data + compact('password'))->assertOk();
        $user->refresh()->update(['phone' => '0999999999']);
        $this->assertNull($user->refresh()->phone_verified_at);
    }

    public function test_attempt_limit_expiry_and_destination_change(): void
    {
        $user = User::where('email', 'khach@freshmart.test')->firstOrFail();
        $user->update(['email_verified_at' => now()]);
        $data = ['identifier' => $user->email];
        $password = Str::random(20);
        $request = $data + ['password' => $password, 'password_confirmation' => $password];
        $this->postJson('/api/v1/auth/recover', $data)->assertOk();
        $pin = AccountCodes::preview($user, 'reset_password');
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/reset', $request + ['otp' => '000000'])->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/reset', $request + ['otp' => $pin])->assertUnprocessable();
        $this->postJson('/api/v1/auth/recover', $data)->assertOk();
        $pin = AccountCodes::preview($user, 'reset_password');
        $this->travel(6)->minutes();
        $this->postJson('/api/v1/auth/reset', $request + ['otp' => $pin])->assertUnprocessable();
        $this->postJson('/api/v1/auth/recover', $data)->assertOk();
        $pin = AccountCodes::preview($user, 'reset_password');
        $user->update(['email' => 'updated@example.test']);
        $this->assertNull($user->email_verified_at);
        $request['identifier'] = $user->email;
        $this->postJson('/api/v1/auth/reset', $request + ['otp' => $pin])->assertUnprocessable();
    }

    public function test_old_code_stays_invalid_after_restoring_the_original_address(): void
    {
        $this->login('khach');
        $user = User::where('email', 'khach@freshmart.test')->firstOrFail();
        $original = $user->email;
        $this->postJson('/api/v1/me/verify', ['channel' => 'email'])->assertOk();
        $code = AccountCodes::preview($user, 'verify_email');
        $this->assertNotNull($code);
        $user->update(['email' => 'changed@example.test']);
        $user->update(['email' => $original]);
        $this->postJson('/api/v1/me/verify', ['channel' => 'email', 'otp' => $code])->assertUnprocessable();
        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_mail_failure_leaves_no_active_reset_code_or_account_specific_error(): void
    {
        $user = User::where('email', 'khach@freshmart.test')->firstOrFail();
        $user->update(['email_verified_at' => now()]);
        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Mail unavailable'));
        $this->app['env'] = 'staging';
        try {
            AccountCodes::issue($user, 'reset_password');
        } finally {
            $this->app['env'] = 'testing';
        }
        $this->assertDatabaseMissing('account_challenges', [
            'user_id' => $user->id, 'purpose' => 'reset_password', 'consumed_at' => null,
        ]);
    }

    public function test_staff_challenge_is_single_use_and_customer_app_cannot_act_as_staff(): void
    {
        $this->seed(BranchStaffSeeder::class);
        config(['services.staff_otp' => true]);
        foreach (['admin', 'quanly.fm01', 'thungan.fm02', 'hoan.fm03'] as $name) {
            $user = User::where('email', $name.'@freshmart.test')->firstOrFail();
            $password = Str::random(16);
            $user->update(['password_hash' => $password]);
            $input = ['identifier' => $user->email, 'password' => $password];
            $this->postJson('/api/v1/auth/web/login', $input)->assertUnprocessable();
            $pin = AccountCodes::preview($user, 'staff_login');
            $this->assertNotNull($pin);
            $this->postJson('/api/v1/auth/mobile/login', $input + ['otp' => '000000'])->assertUnprocessable();
            $this->postJson('/api/v1/auth/web/login', $input + ['otp' => $pin])->assertOk();
            $this->postJson('/api/v1/auth/web/login', $input + ['otp' => $pin])->assertUnprocessable();
            $token = $this->postJson('/api/v1/auth/customer/login', $input)->assertOk()->json('data.access_token');
            $this->withToken($token)->getJson('/api/v1/partners?branch_id=1')->assertForbidden();
        }
    }
}
