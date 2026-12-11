<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebaseAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthApiController extends Controller
{
    public function login(Request $request, FirebaseAuthService $firebaseAuth): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::with('locationModel')
            ->where('username', $validated['username'])
            ->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Username atau kata sandi tidak cocok.',
            ], 401);
        }

        $authResult = $firebaseAuth->signInWithUsernamePassword($user, $validated['password']);

        if (! $authResult['ok']) {
            return response()->json([
                'success' => false,
                'message' => 'Username atau kata sandi tidak cocok.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi Admin Utama.',
            ], 403);
        }

        if (! $user->canAccessPos()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun WMS tidak memiliki akses ke POS API. Gunakan akun Kasir atau Admin Utama.',
            ], 403);
        }

        $issued = $user->createApiToken($validated['device_name'] ?? 'pos-client');

        return response()->json([
            'success' => true,
            'message' => 'Autentikasi berhasil.',
            'token' => $issued['plainTextToken'],
            'token_type' => 'Bearer',
            'firebase' => [
                'uid' => $authResult['firebase_uid'],
                'id_token' => $authResult['id_token'],
                'auth_email' => $authResult['auth_email'],
                'source' => $authResult['source'],
            ],
            'user' => $this->formatUser($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('locationModel');

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->attributes->get('current_api_token');
        if ($token) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Token berhasil dicabut.',
        ]);
    }

    private function formatUser(User $user): array
    {
        $loc = $user->locationModel;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
            'is_admin_gudang' => $user->isAdmin(),
            'location_id' => $user->assignedLocationId(),
            'location' => $loc ? [
                'id' => $loc->id,
                'code' => $loc->code,
                'name' => $loc->name,
                'type' => $loc->type,
                'is_main' => $loc->is_main,
            ] : null,
        ];
    }
}
