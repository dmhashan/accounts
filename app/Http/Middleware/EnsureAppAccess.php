<?php

namespace App\Http\Middleware;

use App\Support\RoleApps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards a role app (/staff, /admin, /coach) and its API. Guests are sent to the
 * shared login and come back to the page they asked for.
 */
class EnsureAppAccess
{
    public function handle(Request $request, \Closure $next, string $app): Response
    {
        $wantsJson = $request->expectsJson() || $request->is('api/*');

        if (!Auth::check()) {
            return $wantsJson
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->guest(route('login.form'));
        }

        $user = $request->user();

        if (!RoleApps::canOpen($user, $app)) {
            if ($wantsJson) {
                return response()->json(['message' => 'You do not have access to this app.'], 403);
            }

            return response()->view('apps.no-access', [
                'tenant' => app('tenant'),
                'appLabel' => RoleApps::APPS[$app]['label'] ?? ucfirst($app),
                'apps' => RoleApps::forUser($user),
            ], 403);
        }

        return $next($request);
    }
}
