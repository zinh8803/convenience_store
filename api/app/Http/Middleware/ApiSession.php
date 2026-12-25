<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AuthSession;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

class ApiSession
{
    public static function accessToken(AuthSession $session): string
    {
        $prefix = $session->client_type === 'customer_mobile' ? 'buyer:' : 'mobile:';

        return Crypt::encryptString($prefix.$session->id.':'.now()->addMinutes(15)->timestamp);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $this->authenticateSession($request, $next);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function authenticateSession(Request $request, Closure $next): Response
    {
        if ($request->bearerToken() === null) {
            // Apply cookie encryption, session startup and CSRF only to browser requests.
            return (new Pipeline(app()))->send($request)
                ->through(app('router')->getMiddlewareGroups()['web'])
                ->then(function (Request $request) use ($next) {
                    $id = $request->session()->get('auth_session_id');
                    if (! $id || ! $request->user()) {
                        throw new AuthenticationException;
                    }
                    $session = $this->activeSession($id, 'web');
                    if ($session->user_id !== $request->user()->id) {
                        throw new AuthenticationException;
                    }
                    $request->attributes->set('auth_session_id', $id);

                    return $next($request);
                });
        }

        try {
            $payload = Crypt::decryptString($request->bearerToken());
        } catch (DecryptException) {
            throw new AuthenticationException;
        }
        $buyer = str_starts_with($payload, 'buyer:');
        if (! preg_match('/^(?:buyer|mobile):(\d+):(\d+)$/D', $payload, $matches) || (int) $matches[2] <= now()->timestamp) {
            throw new AuthenticationException;
        }
        $session = $this->activeSession((int) $matches[1], $buyer ? 'customer_mobile' : 'customer_app');
        if ($buyer) {
            abort_unless($request->routeIs('customer.*', 'cms.public.posts.comment'), 403);
            $request->attributes->set('customer_mobile', true);
        }
        $request->setUserResolver(fn () => $session->user);
        $request->attributes->set('auth_session_id', $session->id);

        return $next($request);
    }

    private function activeSession(int $id, string $client): AuthSession
    {
        $session = AuthSession::with('user')->where('client_type', $client)
            ->whereNull('revoked_at')->where('expires_at', '>', now())->find($id);
        if ($session?->user?->status !== 'active') {
            throw new AuthenticationException;
        }

        return $session;
    }
}
