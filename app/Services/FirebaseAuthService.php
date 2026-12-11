<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseAuthService
{
    protected string $apiKey;
    protected string $baseUrl = 'https://identitytoolkit.googleapis.com/v1';

    public function __construct()
    {
        $this->apiKey = (string) config('firebase.api_key', '');
    }

    /**
     * Authenticate using username mapped to internal Firebase Email (<username>@halfkopi.local) + password.
     * Falls back gracefully to local hash check if Firebase Auth is unreachable offline.
     *
     * @return array{ok: bool, firebase_uid: ?string, id_token: ?string, refresh_token: ?string, auth_email: string, source: string, message: ?string}
     */
    public function signInWithUsernamePassword(User $user, string $password): array
    {
        $authEmail = $user->firebaseAuthEmail();

        // Always verify local hash first if present so tampered/wrong passwords fail fast
        if (! Hash::check($password, $user->password)) {
            return [
                'ok' => false,
                'firebase_uid' => null,
                'id_token' => null,
                'refresh_token' => null,
                'auth_email' => $authEmail,
                'source' => 'local',
                'message' => 'Username atau kata sandi tidak cocok.',
            ];
        }

        if ($this->apiKey === '') {
            return [
                'ok' => true,
                'firebase_uid' => $user->firebase_uid,
                'id_token' => null,
                'refresh_token' => null,
                'auth_email' => $authEmail,
                'source' => 'local',
                'message' => null,
            ];
        }

        try {
            $response = Http::timeout(6)->post("{$this->baseUrl}/accounts:signInWithPassword?key={$this->apiKey}", [
                'email' => $authEmail,
                'password' => $password,
                'returnSecureToken' => true,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $uid = $data['localId'] ?? $user->firebase_uid;

                if ($uid && $user->firebase_uid !== $uid) {
                    $user->forceFill(['firebase_uid' => $uid])->saveQuietly();
                }

                return [
                    'ok' => true,
                    'firebase_uid' => $uid,
                    'id_token' => $data['idToken'] ?? null,
                    'refresh_token' => $data['refreshToken'] ?? null,
                    'auth_email' => $authEmail,
                    'source' => 'firebase',
                    'message' => null,
                ];
            }

            $errorMessage = (string) ($response->json('error.message') ?? '');

            // Auto-provision user in Firebase Auth if local credentials matched but account hasn't been synced yet
            if (in_array($errorMessage, ['EMAIL_NOT_FOUND', 'INVALID_LOGIN_CREDENTIALS'], true)) {
                $created = $this->registerUser($user, $password);
                if ($created['ok']) {
                    return [
                        'ok' => true,
                        'firebase_uid' => $created['firebase_uid'],
                        'id_token' => $created['id_token'],
                        'refresh_token' => $created['refresh_token'],
                        'auth_email' => $authEmail,
                        'source' => 'firebase_provisioned',
                        'message' => null,
                    ];
                }
            }

            Log::warning('Firebase signInWithPassword notice: ' . ($errorMessage ?: $response->body()));
        } catch (\Throwable $e) {
            Log::warning('Firebase Auth unreachable, using local auth fallback: ' . $e->getMessage());
        }

        return [
            'ok' => true,
            'firebase_uid' => $user->firebase_uid,
            'id_token' => null,
            'refresh_token' => null,
            'auth_email' => $authEmail,
            'source' => 'local_fallback',
            'message' => null,
        ];
    }

    /**
     * Register user in Firebase Authentication using internal email (<username>@halfkopi.local).
     *
     * @return array{ok: bool, firebase_uid: ?string, id_token: ?string, refresh_token: ?string, auth_email: string, error: ?string}
     */
    public function registerUser(User $user, string $password): array
    {
        $authEmail = $user->firebaseAuthEmail();

        if ($this->apiKey === '') {
            return [
                'ok' => false,
                'firebase_uid' => null,
                'id_token' => null,
                'refresh_token' => null,
                'auth_email' => $authEmail,
                'error' => 'Firebase API key not configured.',
            ];
        }

        try {
            $response = Http::timeout(6)->post("{$this->baseUrl}/accounts:signUp?key={$this->apiKey}", [
                'email' => $authEmail,
                'password' => $password,
                'displayName' => $user->name,
                'returnSecureToken' => true,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $uid = $data['localId'] ?? null;

                if ($uid && $user->firebase_uid !== $uid) {
                    $user->forceFill(['firebase_uid' => $uid])->saveQuietly();
                }

                return [
                    'ok' => true,
                    'firebase_uid' => $uid,
                    'id_token' => $data['idToken'] ?? null,
                    'refresh_token' => $data['refreshToken'] ?? null,
                    'auth_email' => $authEmail,
                    'error' => null,
                ];
            }

            $err = (string) ($response->json('error.message') ?? $response->body());
            Log::warning("Firebase Auth signUp notice for {$authEmail}: {$err}");

            return [
                'ok' => false,
                'firebase_uid' => $user->firebase_uid,
                'id_token' => null,
                'refresh_token' => null,
                'auth_email' => $authEmail,
                'error' => $err,
            ];
        } catch (\Throwable $e) {
            Log::warning('Firebase Auth signUp error: ' . $e->getMessage());

            return [
                'ok' => false,
                'firebase_uid' => $user->firebase_uid,
                'id_token' => null,
                'refresh_token' => null,
                'auth_email' => $authEmail,
                'error' => $e->getMessage(),
            ];
        }
    }
}
