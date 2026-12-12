<!DOCTYPE html>

<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'POS Kasir') &mdash; Half Kopi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            height: 100%;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f3e6d5;
            color: #3e231c;
            margin: 0;
        }
        .pos-shell {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }
        .pos-rail {
            width: 64px;
            min-width: 64px;
            background: #3e231c;
            border-right: 1px solid rgba(217, 196, 171, 0.2);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 0.75rem 0;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 30;
        }
        .rail-btn {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #d9c4ab;
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
            cursor: pointer;
            border: none;
            background: transparent;
        }
        .rail-btn:hover {
            background: rgba(217, 196, 171, 0.16);
            color: #ffffff;
        }
        .rail-btn.active {
            background: #d9c4ab;
            color: #3e231c;
        }
        .pos-workspace {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .pos-card {
            background: #ffffff;
            border: 1px solid #d9c4ab;
            border-radius: 0.75rem;
            box-shadow: 0 2px 10px rgba(62, 35, 28, 0.05);
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media (max-width: 767px) {
            .pos-shell { flex-direction: column; }
            .pos-rail {
                width: 100%;
                height: auto;
                flex-direction: row;
                padding: 0.5rem 0.75rem;
                position: sticky;
                top: 0;
            }
            .pos-rail-group {
                display: flex;
                flex-direction: row !important;
                gap: 0.35rem;
            }
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
        .pos-rail { background:radial-gradient(ellipse 160% 42% at top left,#422e1a,transparent),#181411; overflow:auto; scrollbar-width:thin; }
        .rail-btn.active { color:#fff5e3; background:#c7984f22; box-shadow:inset 3px 0 #e5ae5e; }
        .rail-btn.active svg { color:#efc280; }
        .rail-btn:focus-visible { outline:2px solid #efc280; }
        .pos-identity,.rail-label,.rail-section,.rail-note { display:none; }
        .pos-card { border-color:#e7dfd4; border-radius:18px; box-shadow:0 4px 18px #422e1a08; }
        @media (min-width:1200px) {
            .pos-rail { width:222px; min-width:222px; padding:22px 14px; gap:28px; }
            .pos-rail-group { width:100%; }
            .pos-identity { display:flex; align-items:center; gap:11px; width:100%; padding:0 9px 16px; color:#fff5e6; }
            .pos-identity b { display:grid; place-items:center; width:40px; height:40px; color:#36200d; background:linear-gradient(145deg,#f6ce87,#bc8136); border-radius:13px; }
            .pos-identity small { display:block; font-size:11px; color:#ceb08a; font-weight:400; }
            .rail-section { display:block; width:100%; padding:10px 13px 0; text-transform:uppercase; letter-spacing:.13em; font-size:10px; color:#c3a67f; }
            .rail-label { display:block; }
            .pos-rail .rail-btn { width:100%; justify-content:flex-start; padding:0 14px; gap:12px; font-size:13px; font-weight:500; }
            .rail-btn svg { width:17px; height:17px; }
            .pos-rail-group:last-child { display:grid; grid-template-columns:34px 1fr; }
            .rail-note { display:block; grid-column:1/-1; padding:13px; font-size:12px; color:#efe3d4; background:#ffffff06; border:1px solid #ffffff14; border-radius:12px; line-height:1.6; }
            .rail-note small { display:block; margin-top:8px; color:#d1ab76; }
        }
        @media (max-width:767px) {
            .pos-rail { gap:6px; padding:6px; }
            .pos-rail-group { flex-shrink:0; }
            .rail-btn { width:38px; }
        }
        .pos-rail{background:radial-gradient(ellipse at top left,#663e2b,transparent 54%),#311a14}
        .rail-btn.active{background:#ffffff16;box-shadow:inset 3px 0 #e4bf93}
        .pos-identity b{background:#e4bf93;color:#40251c}
        .rail-section,.pos-identity small,.rail-note small{color:#d4c399}
    </style>
</head>
<body>
    @php
        $posUser = auth()->user();
    @endphp

<div class="pos-shell">
    {{-- Navigasi POS --}}
    <aside class="pos-rail no-print">
        <div class="pos-rail-group flex flex-col items-center gap-2">
            <div class="pos-identity"><b>HC</b><strong>Half Coffee<small>Point of Sale</small></strong></div>
            <div class="rail-section">Menu utama</div>
            @if($posUser && $posUser->canAccessWms())
            <a href="{{ route('dashboard') }}" title="Buka WMS (Gudang)"
               class="rail-btn">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <span class="rail-label">Dashboard</span>
            </a>
            @endif
            <a href="{{ route('pos.index') }}" title="Kasir POS"
               class="rail-btn {{ request()->routeIs('pos.index') ? 'active' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span class="rail-label">Kasir</span>
            </a>
            <a href="{{ route('pos.orders.index') }}" title="Riwayat & Struk"
               class="rail-btn {{ request()->routeIs('pos.orders.*') ? 'active' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="rail-label">Riwayat pesanan</span>
            </a>
            <a href="{{ route('pos.menus.index') }}" title="Menu & Resep"
               class="rail-btn {{ request()->routeIs('pos.menus.*') ? 'active' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 8h1a4 4 0 0 1 0 8h-1M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8zM6 1v3M10 1v3M14 1v3"/>
                </svg>
                <span class="rail-label">Menu &amp; Resep</span>
            </a>
            <div class="rail-section">Pengaturan</div>
            <a href="{{ route('pos.settings') }}" title="Outlet & Alamat POS"
               class="rail-btn {{ request()->routeIs('pos.settings*') ? 'active' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="rail-label">Outlet &amp; Alamat</span>
            </a>
        </div>

        <div class="pos-rail-group flex flex-col items-center gap-2">
            <span class="hidden md:flex w-8 h-8 rounded-lg items-center justify-center text-[11px] font-extrabold"
                  title="{{ $posUser->name }}"
                  style="background:rgba(217,196,171,0.18);color:#d9c4ab;">
                {{ strtoupper(substr($posUser->name, 0, 1)) }}
            </span>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" title="Keluar" class="rail-btn" style="color:#fda4af;">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                <span class="rail-label">Keluar</span>
                </button>
            </form>
            <div class="rail-note">“Buat transaksi lebih cepat, stok lebih terjaga.”<small>Half Coffee · {{ date('Y') }}</small></div>
        </div>
    </aside>

    {{-- Main POS Workspace --}}
    <div class="pos-workspace">
        @if(session('success') || session('error') || $errors->any())
            <div class="px-4 pt-3 no-print space-y-1.5">
                @if(session('success'))
                    <div class="p-2.5 rounded-lg text-xs font-semibold" style="background:#f9ecdc;border:1px solid #ebd5ba;color:#573323;">
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="p-2.5 rounded-lg text-xs font-semibold" style="background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;">
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="p-2.5 rounded-lg text-xs font-medium space-y-0.5" style="background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;">
                        @foreach($errors->all() as $err)
                            <div>&bull; {{ $err }}</div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <main class="flex-1 p-3 sm:p-4">
            @yield('content')
        </main>
    </div>
</div>

</body>
</html>
