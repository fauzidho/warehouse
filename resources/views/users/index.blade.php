@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page-title', 'Manajemen Pengguna')
@section('page-subtitle', 'Kelola akun dan hak akses staf gudang & barista')

@section('content')
    <div class="space-y-6">

        {{-- Validation Error Alert --}}
        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-950/60 border border-rose-500/40 text-xs text-rose-200 space-y-1">
                <div class="font-bold text-rose-300 flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    Gagal menyimpan data pengguna:
                </div>
                <ul class="list-disc list-inside space-y-0.5 pl-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Info Banner --}}
        <div class="p-4 rounded-xl bg-amber-950/20 border border-amber-500/20 flex items-start gap-3">
            <div class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="text-xs text-zinc-300">
                <span class="font-bold text-white">Panduan Hak Akses Sistem:</span>
                <div class="mt-1 space-y-0.5">
                    <div><span class="text-rose-400 font-semibold">Admin Utama:</span> Super Admin dengan akses penuh ke WMS, POS Kasir, seluruh lokasi, dan pengelolaan akun WMS maupun Kasir.</div>
                    <div><span class="text-amber-400 font-semibold">Admin Gudang:</span> Akses modul WMS untuk Gudang Utama &amp; seluruh outlet (tidak dapat mengakses POS Kasir).</div>
                    <div><span class="text-emerald-400 font-semibold">Admin Outlet:</span> Akses modul WMS khusus pada outlet yang ditugaskan (tidak dapat mengakses POS Kasir).</div>
                    <div><span class="text-sky-400 font-semibold">Kasir POS:</span> Akses khusus aplikasi Kasir POS pada outlet yang ditugaskan (tidak dapat mengakses WMS Gudang).</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Form Tambah Pengguna --}}
            <div class="bg-zinc-900/80 border border-zinc-800 rounded-2xl p-6 h-fit">
                <div class="flex items-center gap-2.5 mb-5">
                    <div
                        class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center border border-amber-500/20">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-white">Tambah Akun Pengguna</h3>
                        <p class="text-[11px] text-zinc-500">Buat akun staf baru (tanpa email)</p>
                    </div>
                </div>

                <form action="{{ route('users.store') }}" method="POST" class="space-y-4" id="addUserForm">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-semibold text-zinc-300 mb-1.5">
                            Nama Lengkap <span class="text-rose-400">*</span>
                        </label>
                        <input type="text" name="name" id="name" placeholder="Cth: Admin Outlet Cibeber" value="{{ old('name') }}"
                            required
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2.5 text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-amber-500 transition-all">
                        @error('name')
                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="username" class="block text-xs font-semibold text-zinc-300 mb-1.5">
                            Username Login <span class="text-rose-400">*</span>
                        </label>
                        <input type="text" name="username" id="username" placeholder="cth: outlet_cibeber / kasir_cibeber"
                            value="{{ old('username') }}" required pattern="[a-zA-Z0-9_.\-]+"
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2.5 text-xs text-zinc-100 placeholder-zinc-600 font-mono focus:outline-none focus:border-amber-500 transition-all">
                        <p class="text-[11px] text-zinc-500 mt-1">Login tanpa email. Gunakan huruf, angka, garis bawah (<code class="text-zinc-300">_</code>), titik, atau strip.</p>
                        @error('username')
                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="role" class="block text-xs font-semibold text-zinc-300 mb-1.5">
                            Hak Akses (Role) <span class="text-rose-400">*</span>
                        </label>
                        <select name="role" id="role" required
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2.5 text-xs text-zinc-100 focus:outline-none focus:border-amber-500 transition-all">
                            <option value="admin_outlet" {{ old('role', 'admin_outlet') == 'admin_outlet' ? 'selected' : '' }}>
                                Admin Outlet &mdash; Khusus WMS Outlet Ditugaskan
                            </option>
                            <option value="kasir" {{ old('role') == 'kasir' ? 'selected' : '' }}>
                                Kasir POS &mdash; Khusus POS Outlet Ditugaskan
                            </option>
                            <option value="admin_gudang" {{ old('role') == 'admin_gudang' ? 'selected' : '' }}>
                                Admin Gudang &mdash; WMS Gudang Utama &amp; Seluruh Outlet
                            </option>
                            <option value="admin_utama" {{ old('role') == 'admin_utama' || old('role') == 'admin' ? 'selected' : '' }}>
                                Admin Utama &mdash; Super Admin (WMS + POS + Kelola Akun)
                            </option>
                        </select>
                        @error('role')
                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="location_id" class="block text-xs font-semibold text-zinc-300 mb-1.5">
                            Lokasi Penugasan <span class="text-rose-400">*</span>
                        </label>
                        <select name="location_id" id="location_id" required
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2.5 text-xs text-zinc-100 focus:outline-none focus:border-amber-500 transition-all">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" data-is-main="{{ $loc->is_main ? '1' : '0' }}" {{ old('location_id') == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->is_main ? '🏢' : '☕' }} {{ $loc->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('location_id')
                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-semibold text-zinc-300 mb-1.5">
                            No. Handphone <span class="text-zinc-600 font-normal">(opsional)</span>
                        </label>
                        <input type="text" name="phone" id="phone" placeholder="08xxxxxxxxxx" value="{{ old('phone') }}"
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2.5 text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-amber-500 transition-all">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-zinc-300 mb-1.5">
                            Kata Sandi Awal <span class="text-rose-400">*</span>
                        </label>
                        <input type="password" name="password" id="password" placeholder="Minimal 6 karakter" required
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2.5 text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-amber-500 transition-all">
                        <p class="text-[11px] text-zinc-600 mt-1">Pengguna dapat mengganti kata sandi setelah login.</p>
                        @error('password')
                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" id="addUserBtn"
                        class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-zinc-950 btn-primary-glow active:scale-[0.98] flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        Daftarkan Pengguna
                    </button>
                </form>
            </div>

            {{-- Tabel Daftar Pengguna --}}
            <div class="lg:col-span-2 space-y-4">

                {{-- Summary --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @php
                        $wmsAdminCount = $users->filter(fn($u) => in_array($u->role, ['admin_utama', 'admin', 'admin_gudang']))->count();
                        $outletAdminCount = $users->filter(fn($u) => in_array($u->role, ['pegawai', 'admin_outlet']))->count();
                        $kasirCount = $users->filter(fn($u) => $u->role === 'kasir')->count();
                    @endphp
                    <div class="p-4 rounded-xl bg-zinc-900/70 border border-zinc-800 text-center">
                        <div class="text-2xl font-black text-white">{{ $users->total() ?? $users->count() }}</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5">Total Pengguna</div>
                    </div>
                    <div class="p-4 rounded-xl bg-zinc-900/70 border border-zinc-800 text-center">
                        <div class="text-2xl font-black text-amber-400">{{ $wmsAdminCount }}</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5">Admin Utama &amp; Gudang</div>
                    </div>
                    <div class="p-4 rounded-xl bg-zinc-900/70 border border-zinc-800 text-center">
                        <div class="text-2xl font-black text-emerald-400">{{ $outletAdminCount }}</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5">Admin Outlet (WMS)</div>
                    </div>
                    <div class="p-4 rounded-xl bg-zinc-900/70 border border-zinc-800 text-center">
                        <div class="text-2xl font-black text-sky-400">{{ $kasirCount }}</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5">Kasir (POS)</div>
                    </div>
                </div>

                {{-- Tabel --}}
                <div class="bg-zinc-900/70 border border-zinc-800 rounded-2xl overflow-hidden">
                    <div class="p-4 border-b border-zinc-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-white">Daftar Akun Pengguna</h3>
                            <span class="text-xs text-zinc-500">({{ $users->total() ?? $users->count() }} terdaftar)</span>
                        </div>
                        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, username, outlet..."
                                class="bg-zinc-950 border border-zinc-700/60 rounded-xl px-3 py-1.5 text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-amber-500">
                            <select name="role" class="bg-zinc-950 border border-zinc-700/60 rounded-xl px-2.5 py-1.5 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                                <option value="">Semua Role</option>
                                <option value="admin_utama" {{ request('role') === 'admin_utama' ? 'selected' : '' }}>Admin Utama</option>
                                <option value="admin_gudang" {{ request('role') === 'admin_gudang' ? 'selected' : '' }}>Admin Gudang</option>
                                <option value="admin_outlet" {{ request('role') === 'admin_outlet' ? 'selected' : '' }}>Admin Outlet</option>
                                <option value="kasir" {{ request('role') === 'kasir' ? 'selected' : '' }}>Kasir POS</option>
                            </select>
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-xs font-semibold border border-zinc-700/60">
                                Filter
                            </button>
                            @if(request()->hasAny(['search', 'role']))
                                <a href="{{ route('users.index') }}" class="px-2.5 py-1.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-400 hover:text-white text-xs border border-zinc-700/60">Reset</a>
                            @endif
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs" style="min-width:600px;">
                            <thead>
                                <tr
                                    class="border-b border-zinc-800 text-zinc-500 font-semibold uppercase tracking-wider text-[10px]">
                                    <th class="py-3 px-4 text-left" style="width:30%;">Pengguna</th>
                                    <th class="py-3 px-4 text-center" style="width:20%;">Role</th>
                                    <th class="py-3 px-4 text-left" style="width:25%;">Lokasi Penugasan</th>
                                    <th class="py-3 px-4 text-center" style="width:12%;">Status</th>
                                    <th class="py-3 px-4 text-right" style="width:13%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-800/50">
                                @forelse($users as $u)
                                    @php
                                        $roleMeta = match ($u->role) {
                                            'admin_utama', 'admin' => ['label' => 'ADMIN UTAMA', 'text' => 'text-rose-400', 'badge' => 'bg-rose-500/10 text-rose-400 border-rose-500/25', 'isCentral' => true],
                                            'admin_gudang' => ['label' => 'ADMIN GUDANG', 'text' => 'text-amber-400', 'badge' => 'bg-amber-500/10 text-amber-400 border-amber-500/25', 'isCentral' => true],
                                            'kasir' => ['label' => 'KASIR POS', 'text' => 'text-sky-400', 'badge' => 'bg-sky-500/10 text-sky-400 border-sky-500/25', 'isCentral' => false],
                                            default => ['label' => 'ADMIN OUTLET', 'text' => 'text-emerald-400', 'badge' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/25', 'isCentral' => false],
                                        };
                                        $uname = $u->username ?? strtolower(str_replace(' ', '_', $u->name));
                                        $assignedLoc = $u->location ?? ($roleMeta['isCentral'] ? 'Gudang Utama (Pusat)' : 'Outlet Cibeber');
                                    @endphp
                                    <tr class="hover:bg-zinc-800/20 transition-colors">
                                        <td class="py-3.5 px-4" style="max-width:0;">
                                            <div class="flex items-center gap-2.5">
                                                <div
                                                    class="w-7 h-7 rounded-lg bg-zinc-800 flex items-center justify-center text-xs font-bold
                                                        {{ $roleMeta['text'] }} shrink-0 border border-zinc-700">
                                                    {{ strtoupper(substr($u->name, 0, 1)) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div
                                                        class="font-semibold text-white text-xs flex items-center gap-1.5 overflow-hidden">
                                                        <span
                                                            class="overflow-hidden text-ellipsis whitespace-nowrap">{{ $u->name }}</span>
                                                        @if($u->id === auth()->id())
                                                            <span
                                                                class="text-[9px] px-1.5 py-0.5 rounded bg-amber-500/10 text-amber-400 border border-amber-500/20 font-bold shrink-0">Anda</span>
                                                        @endif
                                                    </div>
                                                    <div
                                                        class="text-[11px] text-zinc-400 font-mono overflow-hidden text-ellipsis whitespace-nowrap">
                                                        {{ '@' . $uname }}</div>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-4 text-center">
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $roleMeta['badge'] }}">
                                                {{ $roleMeta['label'] }}
                                            </span>
                                        </td>

                                        <td class="py-3.5 px-4">
                                            <div
                                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-zinc-800/90 text-zinc-200 border border-zinc-700/60">
                                                <span>{{ $roleMeta['isCentral'] ? '🏢' : '☕' }}</span>
                                                <span>{{ $assignedLoc }}</span>
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-4 text-center">
                                            @if($u->is_active)
                                                <span
                                                    class="inline-flex items-center gap-1 text-[11px] text-emerald-400 font-medium">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[11px] text-zinc-500 font-medium">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-zinc-600"></span>
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <button type="button"
                                                    onclick="openEditUserModal(this)"
                                                    data-id="{{ $u->id }}"
                                                    data-name="{{ $u->name }}"
                                                    data-username="{{ $uname }}"
                                                    data-role="{{ $u->role }}"
                                                    data-location-id="{{ $u->location_id }}"
                                                    data-phone="{{ $u->phone ?? '' }}"
                                                    data-is-active="{{ $u->is_active ? '1' : '0' }}"
                                                    data-is-self="{{ $u->id === auth()->id() ? '1' : '0' }}"
                                                    class="p-1.5 rounded-lg hover:bg-amber-500/10 text-zinc-400 hover:text-amber-400 transition-all"
                                                    title="Edit Akun Pengguna">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </button>
                                                @if($u->id !== auth()->id())
                                                    <form action="{{ route('users.destroy', $u) }}" method="POST"
                                                        onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}? Tindakan ini tidak dapat dibatalkan.')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                            class="p-1.5 rounded-lg hover:bg-rose-500/10 text-zinc-600 hover:text-rose-400 transition-all"
                                                            title="Hapus Pengguna">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                            </svg>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-12 text-center text-zinc-500 text-xs">
                                            <svg class="w-8 h-8 mx-auto mb-2 text-zinc-700" fill="none" stroke="currentColor"
                                                stroke-width="1.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            Belum ada pengguna terdaftar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($users->hasPages())
                        <div class="p-4 border-t border-zinc-800">
                            {{ $users->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Edit Pengguna --}}
    <div id="editUserModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" style="background:rgba(0,0,0,0.65);">
        <div class="w-full max-w-md bg-zinc-900 border border-zinc-800 rounded-2xl p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-zinc-800 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-white">Edit Akun Pengguna</h3>
                    <p class="text-[11px] text-zinc-400">Ubah username, role, atau outlet penugasan (tanpa email)</p>
                </div>
                <button type="button" onclick="closeEditUserModal()" class="text-zinc-400 hover:text-white text-lg font-bold px-2">&times;</button>
            </div>

            <form id="editUserForm" method="POST" class="space-y-3.5">
                @csrf
                @method('PUT')

                <div>
                    <label for="edit_name" class="block text-xs font-semibold text-zinc-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" id="edit_name" required
                        class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label for="edit_username" class="block text-xs font-semibold text-zinc-300 mb-1">Username Login</label>
                    <input type="text" name="username" id="edit_username" required pattern="[a-zA-Z0-9_.\-]+"
                        class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2 text-xs text-zinc-100 font-mono focus:outline-none focus:border-amber-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit_role" class="block text-xs font-semibold text-zinc-300 mb-1">Hak Akses (Role)</label>
                        <select name="role" id="edit_role" required
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                            <option value="admin_outlet">Admin Outlet (WMS)</option>
                            <option value="kasir">Kasir POS</option>
                            <option value="admin_gudang">Admin Gudang</option>
                            <option value="admin_utama">Admin Utama</option>
                        </select>
                    </div>

                    <div>
                        <label for="edit_location_id" class="block text-xs font-semibold text-zinc-300 mb-1">Lokasi Penugasan</label>
                        <select name="location_id" id="edit_location_id" required
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" data-is-main="{{ $loc->is_main ? '1' : '0' }}">
                                    {{ $loc->is_main ? '🏢' : '☕' }} {{ $loc->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit_phone" class="block text-xs font-semibold text-zinc-300 mb-1">No. Handphone</label>
                        <input type="text" name="phone" id="edit_phone" placeholder="08xxxxxxxxxx"
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                    </div>

                    <div>
                        <label for="edit_password" class="block text-xs font-semibold text-zinc-300 mb-1">Kata Sandi Baru <span class="text-zinc-500 font-normal">(opsional)</span></label>
                        <input type="password" name="password" id="edit_password" placeholder="Kosongkan jika tetap"
                            class="w-full bg-zinc-950 border border-zinc-700/60 rounded-xl px-3.5 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1" id="edit_active_wrap">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="edit_is_active" value="1" class="w-4 h-4 rounded">
                    <label for="edit_is_active" class="text-xs font-medium text-zinc-300 cursor-pointer">Akun Aktif (diizinkan login)</label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-800">
                    <button type="button" onclick="closeEditUserModal()" class="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-zinc-950 text-xs font-bold">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

<script>
    const roleSelect = document.getElementById('role');
    const locationSelect = document.getElementById('location_id');

    function syncLocationDropdown(rSelect, lSelect) {
        if (!rSelect || !lSelect) return;
        const isOutletRole = ['admin_outlet', 'kasir'].includes(rSelect.value);
        const selectedOpt = lSelect.options[lSelect.selectedIndex];
        const isMainSelected = selectedOpt?.dataset.isMain === '1';

        if (isOutletRole && isMainSelected) {
            const firstOutlet = Array.from(lSelect.options).find(o => o.dataset.isMain === '0');
            if (firstOutlet) lSelect.value = firstOutlet.value;
        } else if (!isOutletRole) {
            const mainOpt = Array.from(lSelect.options).find(o => o.dataset.isMain === '1');
            if (mainOpt) lSelect.value = mainOpt.value;
        }
    }

    if (roleSelect && locationSelect) {
        roleSelect.addEventListener('change', () => syncLocationDropdown(roleSelect, locationSelect));
        const hasOldLocation = {{ old('location_id') ? 'true' : 'false' }};
        if (!hasOldLocation) {
            syncLocationDropdown(roleSelect, locationSelect);
        }
    }

    const editRoleSelect = document.getElementById('edit_role');
    const editLocationSelect = document.getElementById('edit_location_id');
    if (editRoleSelect && editLocationSelect) {
        editRoleSelect.addEventListener('change', () => syncLocationDropdown(editRoleSelect, editLocationSelect));
    }

    function openEditUserModal(btn) {
        const user = btn.dataset;
        const modal = document.getElementById('editUserModal');
        const form = document.getElementById('editUserForm');
        form.action = `{{ url('/users') }}/${user.id}`;

        document.getElementById('edit_name').value = user.name || '';
        document.getElementById('edit_username').value = user.username || '';
        document.getElementById('edit_role').value = user.role === 'admin' ? 'admin_utama' : (user.role || 'admin_outlet');
        if (user.locationId) {
            document.getElementById('edit_location_id').value = String(user.locationId);
        }
        document.getElementById('edit_phone').value = user.phone || '';
        document.getElementById('edit_password').value = '';
        document.getElementById('edit_is_active').checked = user.isActive === '1';
        document.getElementById('edit_active_wrap').style.display = user.isSelf === '1' ? 'none' : 'flex';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeEditUserModal() {
        const modal = document.getElementById('editUserModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('addUserForm').addEventListener('submit', function() {
        const btn = document.getElementById('addUserBtn');
        btn.disabled = true;
        btn.innerHTML = `<svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Mendaftarkan...`;
    });
</script>
@endsection