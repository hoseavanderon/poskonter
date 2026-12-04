<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RefreshPersistentLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && ($request->routeIs('login.store') || $request->is('login'))) {
            $request->merge(['remember' => true]);
        }

        $response = $next($request);

        $guard = Auth::guard('web');

        if (! $guard instanceof SessionGuard || ! $guard->check()) {
            return $response;
        }

        $user = $guard->user();
        $token = $user?->getRememberToken();

        if ($user && (! is_string($token) || $token === '')) {
            $token = Str::random(60);
            $guard->getProvider()->updateRememberToken($user, $token);
        }

        if ($user && is_string($token) && $token !== '') {
            $minutes = (int) config('session.lifetime');
            $guard->setRememberDuration($minutes);

            cookie()->queue(cookie(
                $guard->getRecallerName(),
                $user->getAuthIdentifier().'|'.$token.'|'.$user->getAuthPassword(),
                $minutes
            ));
        }

        return $response;
    }
}
