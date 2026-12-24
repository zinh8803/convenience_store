<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\AuthSession;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\RefreshToken;
use App\Models\User;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerAuthAndProfileService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly CustomerRepositoryInterface $customers,
        private readonly InfrastructureRepositoryInterface $infrastructure,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, customer: Customer, session: AuthSession, refresh_token: string}
     */
    public function register(array $data, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        return DB::transaction(function () use ($data, $ipAddress, $userAgent): array {
            /** @var User $user */
            $user = $this->users->create([
                'name' => $data['name'],
                'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : null,
                'phone' => $data['phone'] ?? null,
                'password_hash' => $data['password'],
                'status' => 'active',
                'last_login_at' => now(),
            ]);

            /** @var Customer $customer */
            $customer = $this->customers->create([
                'user_id' => $user->id,
                'customer_code' => 'KH-'.strtoupper(Str::random(8)),
                'full_name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'email' => isset($data['email']) ? strtolower(trim((string) $data['email'])) : null,
                'birthday' => $data['birthday'] ?? null,
                'status' => 'active',
            ]);

            [$session, $plainRefresh] = $this->issueSessionAndRefreshToken(
                $user,
                (string) ($data['client_type'] ?? 'web'),
                $data['device_name'] ?? null,
                $ipAddress,
                $userAgent
            );

            return [
                'user' => $user->load('customer'),
                'customer' => $customer,
                'session' => $session,
                'refresh_token' => $plainRefresh,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, session: AuthSession, refresh_token: string}
     */
    public function login(array $data, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $identifier = trim((string) ($data['identifier'] ?? $data['phone'] ?? $data['email'] ?? ''));
        $user = $this->users->findByIdentifier($identifier);

        if ($user === null || $user->password_hash === null || ! Hash::check((string) $data['password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'identifier' => ['Thông tin đăng nhập không chính xác.'],
            ]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => ["Tài khoản hiện đang ở trạng thái '{$user->status}'."],
            ]);
        }

        $channel = (string) ($data['client_type'] ?? 'web');
        $staffCode = AccountCodes::needsStaffCode($user, $channel);
        if ($staffCode) {
            if (empty($data['otp'])) {
                AccountCodes::issue($user, 'staff_login');
                throw ValidationException::withMessages(['otp' => ['Nhập mã xác nhận nhân viên trong 5 phút.']]);
            }
            AccountCodes::confirm($user, 'staff_login', $data['otp'], static fn (User $fresh) => null);
        }

        return DB::transaction(function () use ($user, $data, $ipAddress, $userAgent, $channel, $staffCode): array {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($locked->status === 'active' && $locked->password_hash === $user->password_hash
                && ($staffCode || ! AccountCodes::needsStaffCode($locked, $channel)), 401);
            $user = $locked;
            $user->fill(['last_login_at' => now()])->save();

            [$session, $plainRefresh] = $this->issueSessionAndRefreshToken(
                $user,
                (string) ($data['client_type'] ?? 'web'),
                $data['device_name'] ?? null,
                $ipAddress,
                $userAgent
            );

            return [
                'user' => $user->load(['customer.membership.membershipTier', 'customer.loyaltyAccount', 'globalRoles', 'branchUsers.roles']),
                'session' => $session,
                'refresh_token' => $plainRefresh,
            ];
        });
    }

    /**
     * @return array{session: AuthSession, refresh_token: string}|array{reused: true}|array{revoked: true}
     */
    public function rotateRefreshToken(string $rawToken, string $audience = 'customer_app'): array
    {
        $tokenHash = hash('sha256', $rawToken);

        return DB::transaction(function () use ($tokenHash, $audience): array {
            // Logout locks the session before its refresh tokens. Keep the same order here.
            $sessionId = RefreshToken::where('token_hash', $tokenHash)->value('auth_session_id');
            if ($sessionId === null) {
                return ['revoked' => true];
            }
            $session = AuthSession::lockForUpdate()->find($sessionId);
            if (! $session || $session->client_type !== $audience) {
                return ['revoked' => true];
            }
            $token = $session->refreshTokens()->where('token_hash', $tokenHash)->lockForUpdate()->first();
            if (! $token) {
                return ['revoked' => true];
            }
            // Reuse detection: if token was already used, immediately revoke the entire session!
            if ($token->used_at !== null) {
                $session->fill([
                    'revoked_at' => now(),
                    'revoked_reason' => 'refresh_token_reuse_detected',
                ])->save();
                $session->pushDevices()->update(['disabled_at' => now()]);
                $session->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);

                // Commit revocation before returning 401.
                return ['reused' => true];
            }

            if ($token->revoked_at !== null || $session->revoked_at !== null) {
                return ['revoked' => true];
            }
            if ($token->expires_at->isPast() || $session->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'refresh_token' => ['Phiên đăng nhập hoặc refresh token đã hết hạn.'],
                ]);
            }

            $now = now();
            $token->fill(['used_at' => $now])->save();

            $newPlain = Str::random(64);
            RefreshToken::query()->create([
                'auth_session_id' => $session->id,
                'token_hash' => hash('sha256', $newPlain),
                'parent_token_id' => $token->id,
                'expires_at' => $audience === 'shipper_app' ? $session->expires_at : $now->copy()->addDays(30),
            ]);

            $session->fill(['last_seen_at' => $now])->save();

            return [
                'session' => $session->refresh(),
                'refresh_token' => $newPlain,
            ];
        });
    }

    public function getOrEnsureCustomerProfile(User $user): Customer
    {
        $existing = $this->customers->findByUserId($user->id);
        if ($existing !== null) {
            return $existing;
        }

        /** @var Customer $created */
        $created = $this->customers->create([
            'user_id' => $user->id,
            'customer_code' => 'KH-'.strtoupper(Str::random(8)),
            'full_name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'status' => 'active',
        ]);

        return $created->load(['membership.membershipTier', 'loyaltyAccount']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data): Customer
    {
        return DB::transaction(function () use ($user, $data): Customer {
            $customer = $this->getOrEnsureCustomerProfile($user);

            if (! empty($data['full_name'])) {
                $user->fill(['name' => $data['full_name']])->save();
            }

            /** @var Customer $updated */
            $updated = $this->customers->update($customer, array_intersect_key($data, array_flip([
                'full_name',
                'phone',
                'email',
                'birthday',
            ])));

            return $updated->load(['membership.membershipTier', 'loyaltyAccount']);
        });
    }

    public function listMySessions(int $userId): Collection
    {
        return $this->users->listActiveSessionsForUser($userId);
    }

    public function revokeMySession(int $userId, int|string $sessionId): AuthSession
    {
        return DB::transaction(function () use ($userId, $sessionId): AuthSession {
            $session = $this->users->findSessionForUserOrFail($userId, $sessionId);
            $session->fill([
                'revoked_at' => now(),
                'revoked_reason' => 'user_logout',
            ])->save();

            $session->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);

            $session->pushDevices()->update(['disabled_at' => now()]);

            return $session->refresh();
        });
    }

    public function paginateNotifications(int $userId, int $perPage = 20): LengthAwarePaginator
    {
        return $this->infrastructure->paginateUserNotifications($userId, $perPage);
    }

    public function markNotificationRead(int $userId, int|string $notificationId): Notification
    {
        return $this->infrastructure->markNotificationAsRead($userId, $notificationId);
    }

    /**
     * @return array{0: AuthSession, 1: string}
     */
    private function issueSessionAndRefreshToken(
        User $user,
        string $clientType,
        ?string $deviceName,
        ?string $ipAddress,
        ?string $userAgent
    ): array {
        $now = now();

        $session = AuthSession::query()->create([
            'public_id' => Str::uuid()->toString(),
            'user_id' => $user->id,
            'client_type' => $clientType,
            'device_name' => $deviceName,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'last_seen_at' => $now,
            'expires_at' => $now->copy()->addDays(30),
        ]);

        if ($clientType === 'web') {
            return [$session, ''];
        }

        $plainRefresh = Str::random(64);
        RefreshToken::query()->create([
            'auth_session_id' => $session->id,
            'token_hash' => hash('sha256', $plainRefresh),
            'parent_token_id' => null,
            'expires_at' => $now->copy()->addDays(30),
        ]);

        return [$session, $plainRefresh];
    }
}
