<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Exceptions\UnauthorizedActionException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Enforce role-based access control on every protected route.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            throw new UnauthorizedActionException('Your account is currently inactive. Please contact the administrator.');
        }

        $allowedRoles = array_map(
            static fn (string $role): UserRole => UserRole::from($role),
            $roles,
        );

        if ($allowedRoles !== [] && ! $user->hasRole(...$allowedRoles)) {
            throw new UnauthorizedActionException('You do not have permission to access this workspace.');
        }

        return $next($request);
    }
}
