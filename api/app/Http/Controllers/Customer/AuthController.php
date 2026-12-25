<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
use App\Http\Middleware\ApiSession;
use App\Http\Middleware\StaffAccess;
use App\Http\Requests\Customer\LoginRequest;
use App\Http\Requests\Customer\RefreshTokenRequest;
use App\Http\Requests\Customer\RegisterCustomerRequest;
use App\Http\Resources\Customer\AuthSessionResource;
use App\Http\Resources\Customer\CustomerProfileResource;
use App\Services\Customer\CustomerAuthAndProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    public function __construct(
        private readonly CustomerAuthAndProfileService $authService,
    ) {}

    public function register(RegisterCustomerRequest $request): JsonResponse
    {
        $app = $request->routeIs('customer.app.register');
        $result = $this->authService->register(
            ['client_type' => $app ? 'customer_mobile' : 'web'] + $request->validated(),
            $request->ip(),
            $request->userAgent()
        );

        if (! $app) {
            $this->startWebSession($request, $result);
        }

        return $this->created([
            ...($app ? $this->tokens($result) : []),
            'user_id' => (string) $result['user']->id,
            'session' => new AuthSessionResource($result['session']),
            'customer' => new CustomerProfileResource($result['customer']),
        ])->header('Cache-Control', 'no-store');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $app = $request->routeIs('customer.app.login');
        $mobile = $app || $request->routeIs('customer.auth.mobile_login');
        $result = $this->authService->login(
            ['client_type' => $app ? 'customer_mobile' : ($mobile ? 'customer_app' : 'web')] + $request->validated(),
            $request->ip(),
            $request->userAgent()
        );

        if (! $mobile) {
            $this->startWebSession($request, $result);
        }

        return $this->ok([
            'user_id' => (string) $result['user']->id,
            'display_name' => $result['user']->name,
            'session' => new AuthSessionResource($result['session']),
            ...($mobile ? $this->tokens($result) : []),
            'customer' => $result['user']->customer ? new CustomerProfileResource($result['user']->customer) : null,
        ])->header('Cache-Control', 'no-store');
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $result = $this->authService->rotateRefreshToken((string) $request->validated('refresh_token'), $request->routeIs('customer.app.refresh') ? 'customer_mobile' : 'customer_app');
        if (isset($result['revoked'])) {
            return response()->json(['error' => ['code' => 'SESSION_REVOKED', 'message' => 'Phiên đăng nhập không còn hiệu lực.']], 401);
        }


        if ($result['reused'] ?? false) {
            return response()->json(['error' => ['code' => 'REFRESH_REUSED', 'message' => 'Phiên đăng nhập đã bị thu hồi.']], 401);
        }

        return $this->ok([
            'session' => new AuthSessionResource($result['session']),
            ...$this->tokens($result),
        ])->header('Cache-Control', 'no-store');
    }

    private function startWebSession(Request $request, array $result): void
    {
        Auth::guard('web')->login($result['user']);
        $request->session()->regenerate();
        $request->session()->put('auth_session_id', $result['session']->id);
    }

    private function tokens(array $result): array
    {
        return [
            'access_token' => ApiSession::accessToken($result['session']),
            'refresh_token' => $result['refresh_token'],
        ];
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        $customer = $this->authService->getOrEnsureCustomerProfile($user);
        $global = $user->globalRoles()->where('scope_type', 'global')->with('permissions')->get();
        $assignments = $user->branchUsers()->onDuty()->whereHas('roles')->with('roles.permissions')->get();
        if ($request->attributes->get('customer_mobile')) {
            $global = collect();
            $assignments = collect();
        }
        $grants = $assignments->map(function ($assignment) {
            $roles = $assignment->roles->where('scope_type', 'branch');
            $permissions = $roles->flatMap->permissions->pluck('code')->intersect(StaffAccess::BRANCH_ACTIONS);
            if ($roles->contains('code', 'shipper') || $permissions->contains('admin.deliveries.assign')) {
                $permissions->push('admin.deliveries.index');
            }

            return ['branch_id' => (string) $assignment->branch_id, 'permissions' => $permissions->unique()->values()];
        });

        return $this->ok([
            'user_id' => (string) $user->id,
            'session_id' => (string) $request->attributes->get('auth_session_id'),
            'global_roles' => $global->pluck('code'),
            'permissions' => $global->flatMap->permissions->pluck('code')->unique()->values(),
            'branch_ids' => $grants->pluck('branch_id'),
            'branch_grants' => $grants,
            'display_name' => $user->name,
            'phone_verified' => $user->phone_verified_at !== null,
            'email_verified' => $user->email_verified_at !== null,
            'email' => $user->email,
            'phone' => $user->phone,
            'customer' => new CustomerProfileResource($customer),
        ])->header('Cache-Control', 'no-store');
    }

    public function sessions(Request $request): JsonResponse
    {
        $sessions = $this->authService->listMySessions($this->requireUserId($request));

        return $this->ok(AuthSessionResource::collection($sessions));
    }

    public function revokeSession(Request $request, string $id): Response
    {
        $this->authService->revokeMySession($this->requireUserId($request), $id);

        return $this->noContent();
    }

    public function revokeGroup(Request $request): Response
    {
        $data = $request->validate(['password' => 'required|string', 'scope' => 'required|in:others,all']);
        $user = $this->requireUser($request);
        abort_unless(Hash::check($data['password'], $user->password_hash), 422, 'Mật khẩu không chính xác.');
        $current = $request->attributes->get('auth_session_id');
        foreach ($user->authSessions()->whereNull('revoked_at')->get() as $session) {
            if ((string) $session->id !== (string) $current) {
                $this->authService->revokeMySession($user->id, $session->id);
            }
        }

        return $data['scope'] === 'all' ? $this->logout($request) : $this->noContent();
    }

    public function logout(Request $request): Response
    {
        $this->authService->revokeMySession($this->requireUserId($request), $request->attributes->get('auth_session_id'));
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->noContent();
    }
}
