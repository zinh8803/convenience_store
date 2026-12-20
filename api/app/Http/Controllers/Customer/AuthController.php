<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\ApiController;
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
            $request->validated(),
            $request->ip(),
            $request->userAgent()
        );

        return $this->created([
            'user_id' => (string) $result['user']->id,
            'session' => new AuthSessionResource($result['session']),
            'refresh_token' => $result['refresh_token'],
            'customer' => new CustomerProfileResource($result['customer']),
        ])->header('Cache-Control', 'no-store');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->validated(),
            $request->ip(),
            $request->userAgent()
        );

        return $this->ok([
            'user_id' => (string) $result['user']->id,
            'display_name' => $result['user']->name,
            'session' => new AuthSessionResource($result['session']),
            'refresh_token' => $result['refresh_token'],
            'customer' => $result['user']->customer ? new CustomerProfileResource($result['user']->customer) : null,
        ])->header('Cache-Control', 'no-store');
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $result = $this->authService->rotateRefreshToken((string) $request->validated('refresh_token'));

        return $this->ok([
            'session' => new AuthSessionResource($result['session']),
            'refresh_token' => $result['refresh_token'],
        ])->header('Cache-Control', 'no-store');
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
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->noContent();
    }
}
