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
            background: #efe4d8;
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
    </style>
</head>
<body>
    @php
        $posUser = auth()->user();
    @endphp

    <div class="pos-shell">
        {{-- Slim Left Icon Rail --}}
        <aside class="pos-rail no-print">
            <div class="pos-rail-group flex flex-col items-center gap-2">
                <a href="{{ route('pos.index') }}" title="Kasir POS"
                   class="rail-btn {{ request()->routeIs('pos.index') ? 'active' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </a>

                <a href="{{ route('pos.menus.index') }}" title="Menu & Resep"
                   class="rail-btn {{ request()->routeIs('pos.menus.*') ? 'active' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 8h1a4 4 0 0 1 0 8h-1M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8zM6 1v3M10 1v3M14 1v3"/>
                    </svg>
                </a>

                <a href="{{ route('pos.orders.index') }}" title="Riwayat & Struk"
                   class="rail-btn {{ request()->routeIs('pos.orders.*') ? 'active' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </a>

                <a href="{{ route('pos.settings') }}" title="Outlet & Alamat POS"
                   class="rail-btn {{ request()->routeIs('pos.settings*') ? 'active' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </a>

                @if($posUser && $posUser->canAccessWms())
                <a href="{{ route('dashboard') }}" title="Buka WMS (Gudang)"
                   class="rail-btn">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </a>
                @endif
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
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main POS Workspace --}}
        <div class="pos-workspace">
            @if(session('success') || session('error') || $errors->any())
                <div class="px-4 pt-3 no-print space-y-1.5">
                    @if(session('success'))
                        <div class="p-2.5 rounded-lg text-xs font-semibold" style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;">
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
