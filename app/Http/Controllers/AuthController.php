<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FirebaseAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request, FirebaseAuthService $firebaseAuth)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $user = User::where('username', $credentials['username'])->first();

        if (! $user) {
            return back()->withErrors([
                'username' => 'Username atau kata sandi tidak cocok dengan data kami.',
            ])->onlyInput('username');
        }

        $authResult = $firebaseAuth->signInWithUsernamePassword($user, $credentials['password']);

        if (! $authResult['ok']) {
            return back()->withErrors([
                'username' => 'Username atau kata sandi tidak cocok dengan data kami.',
            ])->onlyInput('username');
        }

        if (! $user->is_active) {
            return back()->withErrors([
                'username' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
            ]);
        }

        $loginTarget = $request->input('login_target', 'wms');

        if ($loginTarget === 'pos' && ! $user->canAccessPos()) {
            return back()->withErrors([
                'username' => 'Akun WMS tidak memiliki akses ke POS Kasir. Gunakan akun Kasir atau Admin Utama.',
            ])->onlyInput('username');
        }

        if ($loginTarget === 'wms' && ! $user->canAccessWms()) {
            return back()->withErrors([
                'username' => 'Akun Kasir hanya dapat masuk ke mode POS (Kasir).',
            ])->onlyInput('username');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if (! empty($authResult['id_token'])) {
            $request->session()->put('firebase_id_token', $authResult['id_token']);
            $request->session()->put('firebase_uid', $authResult['firebase_uid']);
        }

        $targetRoute = ($loginTarget === 'pos' || $user->isKasir())
            ? route('pos.index')
            : route('dashboard');

        return redirect()->intended($targetRoute)
            ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
