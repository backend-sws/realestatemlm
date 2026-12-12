<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\UnauthorizedActionException;
use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $moduleKey = PermissionService::resolveModuleFromRequest($request);
        $submoduleKey = PermissionService::resolveSubmoduleFromRequest($request);

        foreach ($permissions as $permission) {
            if (
                str_starts_with($permission, 'module.')
                && substr_count($permission, '.') === 1
                && $submoduleKey !== null
                && $request->isMethod('GET')
                && PermissionService::canAccess($user, $submoduleKey)
            ) {
                return $next($request);
            }

            if (PermissionService::canAccessForModule($user, $permission, $moduleKey, $submoduleKey)) {
                if (
                    str_starts_with($permission, 'module.')
                    && substr_count($permission, '.') === 1
                    && $submoduleKey !== null
                    && $request->isMethod('GET')
                    && ! PermissionService::canAccess($user, $submoduleKey)
                ) {
                    continue;
                }

                return $next($request);
            }
        }

        throw new UnauthorizedActionException('You do not have permission to access this module or action.');
    }
}
