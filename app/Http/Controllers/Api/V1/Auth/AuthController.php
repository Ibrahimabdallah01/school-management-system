<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class AuthController extends Controller
{
    // POST /api/v1/auth/login
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::withoutGlobalScopes()
            ->where('email', $request->email)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$user->is_active) {
            return response()->json([
                'message' => 'Your account has been deactivated. Please contact admin.',
            ], 403);
        }

        if (!$user->school?->hasActiveSubscription()) {
            return response()->json([
                'message' => 'School subscription has expired.',
                'code'    => 'SUBSCRIPTION_EXPIRED',
            ], 402);
        }

        // Set school context
        app()->instance('current_school_id', $user->school_id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($user->school_id);

        // Record login
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Revoke old tokens, issue new one
        $user->tokens()->delete();
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token'   => $token,
            'user'    => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'avatar'     => $user->avatar,
                'roles'      => $user->getRoleNames(),
                'permissions'=> $user->getAllPermissions()->pluck('name'),
                'school'     => [
                    'id'   => $user->school->id,
                    'name' => $user->school->name,
                    'logo' => $user->school->logo,
                ],
            ],
        ]);
    }

    // POST /api/v1/auth/logout
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    // GET /api/v1/auth/me
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('school');

        app(PermissionRegistrar::class)->setPermissionsTeamId($user->school_id);

        return response()->json([
            'data' => [
                'id'          => $user->id,
                'name'        => $user->name,
                'email'       => $user->email,
                'avatar'      => $user->avatar,
                'last_login'  => $user->last_login_at,
                'roles'       => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()->pluck('name'),
                'school'      => [
                    'id'                => $user->school->id,
                    'name'              => $user->school->name,
                    'logo'              => $user->school->logo,
                    'subscription_plan' => $user->school->subscription_plan,
                ],
            ],
        ]);
    }
}