<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();

        if (! $plainToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi Bearer tidak ditemukan.',
            ], 401);
        }

        $apiToken = ApiToken::with('user.locationModel')
            ->where('token', hash('sha256', $plainToken))
            ->first();

        if (! $apiToken || $apiToken->isExpired() || ! $apiToken->user) {
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi tidak valid atau telah kedaluwarsa.',
            ], 401);
        }

        if (! $apiToken->user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pengguna dinonaktifkan.',
            ], 403);
        }

        $apiToken->forceFill(['last_used_at' => now()])->save();

        Auth::setUser($apiToken->user);
        $request->setUserResolver(fn () => $apiToken->user);
        $request->attributes->set('current_api_token', $apiToken);

        return $next($request);
    }
}
