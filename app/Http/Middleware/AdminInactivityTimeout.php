<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminInactivityTimeout
{
    public const SESSION_KEY = 'admin_last_activity_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->canAccessAdminPanel()) {
            return $next($request);
        }

        $timeoutSeconds = max(60, (int) config('session.admin_idle_timeout', 600));
        $lastActivity = $request->session()->get(self::SESSION_KEY);
        $now = time();

        if ($lastActivity !== null && ($now - (int) $lastActivity) >= $timeoutSeconds) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Session expired due to inactivity.',
                ], 401);
            }

            $minutes = (int) max(1, round($timeoutSeconds / 60));

            return redirect()
                ->route('login')
                ->with('status', "You were automatically logged out after {$minutes} minutes of inactivity. Please sign in again.");
        }

        $request->session()->put(self::SESSION_KEY, $now);

        return $next($request);
    }
}
