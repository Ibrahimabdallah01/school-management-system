<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSchoolSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->isSuperAdmin()) {
            return $next($request);
        }

        if (!$user->school?->hasActiveSubscription()) {
            return response()->json([
                'message' => 'School subscription has expired.',
                'code'    => 'SUBSCRIPTION_EXPIRED',
            ], 402);
        }

        return $next($request);
    }
}