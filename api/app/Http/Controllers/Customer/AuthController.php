<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
use App\Http\Middleware\ApiSession;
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

class AuthController extends ApiController
{
    public function __construct(
        private readonly CustomerAuthAndProfileService $authService,
    ) {}

    public function register(RegisterCustomerRequest $request): JsonResponse
    {
        $result = $this->authService->register(
            ['client_type' => 'web'] + $request->validated(),
            $request->ip(),
            $request->userAgent()
        );

        $this->startWebSession($request, $result);

        return $this->created([
            'user_id' => (string) $result['user']->id,
            'session' => new AuthSessionResource($result['session']),
            'customer' => new CustomerProfileResource($result['customer']),
        ])->header('Cache-Control', 'no-store');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $mobile = $request->routeIs('customer.auth.mobile_login');
        $result = $this->authService->login(
            ['client_type' => $mobile ? 'customer_app' : 'web'] + $request->validated(),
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
        $result = $this->authService->rotateRefreshToken((string) $request->validated('refresh_token'));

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

        return $this->ok([
            'user_id' => (string) $user->id,
            'display_name' => $user->name,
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
