<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SchoolScopeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            app()->instance('current_school_id', $user->school_id);
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->school_id);
        }

        return $next($request);
    }
}