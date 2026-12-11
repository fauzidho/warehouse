<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\User;
use App\Services\FirebaseAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('locationModel')->withCount('stockTransactions');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereHas('locationModel', fn($lq) => $lq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('name')->paginate(10)->withQueryString();
        $locations = Location::orderBy('id')->get();

        return view('users.index', compact('users', 'locations'));
    }

    public function store(Request $request, FirebaseAuthService $firebaseAuth)
    {
        $this->resolveLocationInput($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'role' => ['required', Rule::in(['admin_utama', 'admin_gudang', 'admin_outlet', 'kasir', 'admin', 'pegawai'])],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $location = Location::find($validated['location_id']);
        if (in_array($validated['role'], ['admin_outlet', 'kasir', 'pegawai']) && $location?->is_main) {
            return back()->withInput()->withErrors([
                'location_id' => 'Akun Outlet / Kasir harus ditugaskan ke salah satu dari 5 outlet.',
            ]);
        }

        $plainPassword = $validated['password'];
        $validated['email'] = null;
        $validated['password'] = Hash::make($plainPassword);
        $validated['is_active'] = true;

        $user = User::create($validated);
        $firebaseAuth->registerUser($user, $plainPassword);

        return redirect()->route('users.index')
            ->with('success', 'Pengguna baru berhasil didaftarkan.');
    }

    public function update(Request $request, User $user)
    {
        $this->resolveLocationInput($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username,' . $user->id],
            'role' => ['required', Rule::in(['admin_utama', 'admin_gudang', 'admin_outlet', 'kasir', 'admin', 'pegawai'])],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $location = Location::find($validated['location_id']);
        if (in_array($validated['role'], ['admin_outlet', 'kasir', 'pegawai']) && $location?->is_main) {
            return back()->withInput()->withErrors([
                'location_id' => 'Akun Outlet / Kasir harus ditugaskan ke salah satu dari 5 outlet.',
            ]);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        // Jangan biarkan user menonaktifkan dirinya sendiri
        if ($user->id === Auth::id()) {
            $validated['is_active'] = true;
            $validated['role'] = $user->role;
        }

        $user->update($validated);

        return redirect()->route('users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    private function resolveLocationInput(Request $request): void
    {
        if (!$request->filled('location_id') && $request->filled('location')) {
            $locId = Location::where('name', $request->input('location'))
                ->orWhere('code', $request->input('location'))
                ->value('id');
            if ($locId) {
                $request->merge(['location_id' => $locId]);
            }
        }
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->stockTransactions()->count() > 0) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena tercatat dalam riwayat transaksi gudang. Anda dapat menonaktifkan akunnya.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
