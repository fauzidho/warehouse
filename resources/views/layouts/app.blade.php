<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &mdash; Gudang Half Kopi</title>
    <meta name="description" content="Sistem Manajemen Gudang & Inventori Half Kopi">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SheetJS (Excel Parser & Exporter) -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            height: 100%;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #d9c4ab !important;
            color: #3e231c !important;
        }

        /* ─── ROOT LAYOUT ─── */
        .layout {
            display: flex;
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            width: 100%;
            position: relative;
            background: #d9c4ab !important;
        }

        /* ─── SIDEBAR (WARNA COKELAT #3E231C) ─── */
        #sidebar {
            width: 264px;
            min-width: 264px;
            height: 100vh;
            background: #3e231c !important;
            border-right: 1px solid rgba(217, 196, 171, 0.25) !important;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            flex-shrink: 0;
            transition: margin-left 0.25s ease, transform 0.25s ease;
        }

        /* DESKTOP: Collapsed mode (Sidebar menutup halus tanpa menarik/memotong konten) */
        @media (min-width: 1024px) {
            body.sidebar-collapsed #sidebar {
                margin-left: -264px !important;
                border-right-color: transparent !important;
                pointer-events: none;
            }
        }

        /* ─── TOMBOL TOGGLE DI TENGAH PERBATASAN SIDEBAR & LAMAN UTAMA ─── */
        .sidebar-edge-toggle {
            position: fixed;
            top: 50% !important;
            left: 250px;
            transform: translateY(-50%) !important;
            width: 28px;
            height: 52px;
            border-radius: 8px;
            background: #d9c4ab !important;
            border: 2px solid #3e231c !important;
            color: #3e231c !important;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 300;
            box-shadow: 0 4px 16px rgba(62, 35, 28, 0.2) !important;
            user-select: none;
            -webkit-user-select: none;
            touch-action: manipulation;
            transition: left 0.25s ease, background 0.15s, color 0.15s, border-color 0.15s;
        }

        .sidebar-edge-toggle::before {
            content: '';
            position: absolute;
            inset: -8px -10px;
            cursor: pointer;
        }

        .sidebar-edge-toggle svg {
            pointer-events: none;
            flex-shrink: 0;
        }

        .sidebar-edge-toggle:hover {
            background: #3e231c !important;
            color: #d9c4ab !important;
            border-color: #d9c4ab !important;
            box-shadow: 0 0 20px rgba(62, 35, 28, 0.4) !important;
        }

        .sidebar-edge-toggle:active {
            background: #2a1712 !important;
            color: #ffffff !important;
        }

        /* KETIKA SIDEBAR MENUTUP (COLLAPSED) */
        body.sidebar-collapsed .sidebar-edge-toggle {
            left: 0px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            width: 26px !important;
            height: 52px !important;
            border-radius: 0 10px 10px 0 !important;
            border-left: none !important;
            background: #d9c4ab !important;
            color: #3e231c !important;
            border: 2px solid #3e231c !important;
            border-left: none !important;
            box-shadow: 4px 0 16px rgba(62, 35, 28, 0.2) !important;
        }

        body.sidebar-collapsed .sidebar-edge-toggle:hover {
            background: #3e231c !important;
            color: #d9c4ab !important;
            border-color: #d9c4ab !important;
        }

        body.sidebar-collapsed .sidebar-edge-toggle:active {
            background: #2a1712 !important;
            color: #ffffff !important;
        }

        @media (max-width: 1023px) {
            .sidebar-edge-toggle { display: none !important; }
        }

        /* MOBILE & TABLET: sidebar jadi fixed overlay */
        .hamburger {
            display: none;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: #3e231c;
            border: 1px solid rgba(62, 35, 28, 0.2);
            color: #d9c4ab;
            cursor: pointer;
            line-height: 0;
            flex-shrink: 0;
            transition: background 0.15s, color 0.15s;
        }
        .hamburger:hover {
            background: #2a1712;
            color: #ffffff;
        }
        .sidebar-close-btn {
            display: none;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(217, 196, 171, 0.14);
            border: 1px solid rgba(217, 196, 171, 0.28);
            color: #d9c4ab;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.15s, color 0.15s;
        }
        .sidebar-close-btn:hover {
            background: rgba(217, 196, 171, 0.25);
            color: #ffffff;
        }

        @media (max-width: 1023px) {
            #sidebar {
                position: fixed;
                top: 0; left: 0; bottom: 0;
                z-index: 200;
                transform: translateX(-100%);
            }
            #sidebar.open { transform: translateX(0); }
            .hamburger { display: inline-flex !important; }
            .sidebar-close-btn { display: inline-flex !important; }
            .topbar { padding: 0 1.125rem; }
        }

        /* ─── SIDEBAR INNER ─── */
        .sidebar-brand {
            height: 64px;
            min-height: 64px;
            max-height: 64px;
            padding: 0 1rem;
            border-bottom: 1px solid rgba(217, 196, 171, 0.25) !important;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            box-sizing: border-box;
        }
        .sidebar-user {
            padding: 0.625rem 0.875rem;
            flex-shrink: 0;
        }
        .sidebar-nav {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 0.5rem 0.75rem;
        }
        .sidebar-nav::-webkit-scrollbar { width: 3px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: #d9c4ab; border-radius: 9999px; }
        .sidebar-footer {
            padding: 0.75rem;
            border-top: 1px solid rgba(217, 196, 171, 0.25) !important;
            flex-shrink: 0;
        }

        /* ─── NAV LINKS ─── */
        .nav-section-label {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            color: #d9c4ab;
            opacity: 0.85;
            padding: 0.875rem 0.5rem 0.3rem;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 500;
            color: #d9c4ab;
            text-decoration: none;
            position: relative;
            margin-bottom: 3px;
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .nav-link:hover { 
            background: rgba(217, 196, 171, 0.16); 
            color: #ffffff;
            transform: translateX(2px);
        }
        .nav-link.active,
        .nav-link.active-green,
        .nav-link.active-amber,
        .nav-link.active-cyan,
        .nav-link.active-violet { 
            background: #d9c4ab !important; 
            color: #3e231c !important; 
            font-weight: 700 !important; 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2) !important;
        }
        .nav-link.active::before,
        .nav-link.active-green::before,
        .nav-link.active-amber::before,
        .nav-link.active-cyan::before,
        .nav-link.active-violet::before {
            content: '';
            position: absolute;
            left: 0; top: 15%;
            bottom: 15%;
            width: 4px;
            background: #3e231c;
            border-radius: 0 4px 4px 0;
        }
        .nav-link svg { flex-shrink: 0; }
        .nav-link .sub { margin-left: auto; font-size: 10px; color: #d9c4ab; opacity: 0.85; white-space: nowrap; }
        .nav-link.active .sub,
        .nav-link.active-green .sub,
        .nav-link.active-amber .sub,
        .nav-link.active-cyan .sub,
        .nav-link.active-violet .sub { color: #3e231c; opacity: 0.9; }

        /* ─── MAIN AREA (WARNA BEIGE #D9C4AB) ─── */
        .main-area {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            background: #d9c4ab !important;
        }

        /* ─── TOPBAR ─── */
        .topbar {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0 1.75rem;
            height: 64px;
            min-height: 64px;
            max-height: 64px;
            background: #d9c4ab !important;
            border-bottom: 1.5px solid #c4ac91 !important;
            backdrop-filter: blur(12px);
            flex-shrink: 0;
            box-sizing: border-box;
        }

        /* ─── CONTENT SCROLL ─── */
        .content-scroll {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            overflow-x: auto;
            background: #d9c4ab !important;
        }
        .content-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .content-scroll::-webkit-scrollbar-thumb { background: #c4ac91; border-radius: 9999px; }
        .content-scroll::-webkit-scrollbar-thumb:hover { background: #b58d7c; }

        /* ─── GLOBAL PALET COKELAT #3E231C & BEIGE #D9C4AB ─── */
        /* Semua Kartu & Container di Main */
        .layout main :is(
            div[class*="rounded-2xl"],
            div[class*="rounded-xl"],
            [class~="bg-zinc-900"],
            [class~="bg-zinc-950"],
            [class~="bg-zinc-800"],
            .dashboard-kpi,
            .dashboard-panel,
            .dashboard-recent,
            .dashboard-guide
        ):not(.dashboard-welcome):not(.dashboard-welcome *):not(.hero-brown):not(.hero-brown *):not(button):not(button *):not(a[class*="from-"]):not(a[class*="from-"] *):not(button[class*="from-"]):not(button[class*="from-"] *):not([class*="bg-emerald-"]):not([class*="bg-rose-"]):not([class*="bg-amber-"]) {
            background: #ffffff !important;
            background-color: #ffffff !important;
            border-color: #d9c4ab !important;
            box-shadow: 0 4px 18px rgba(62, 35, 28, 0.06) !important;
        }

        .layout main :is(
            [class*="border-zinc-800"],
            [class*="border-zinc-700"],
            [class*="border-zinc-600"]
        ):not(.dashboard-welcome):not(.dashboard-welcome *):not(.hero-brown):not(.hero-brown *) {
            border-color: #d9c4ab !important;
        }

        /* Tipografi: Deep Brown #3E231C */
        .layout main :is(
            h1, h2, h3, h4, h5, h6,
            [class~="text-white"],
            td[class~="text-white"],
            th[class~="text-white"]
        ):not(.dashboard-welcome):not(.dashboard-welcome *):not(.hero-brown):not(.hero-brown *):not(.btn *):not(button *):not(a[class*="from-"] *):not(button[class*="from-"] *):not([class*="bg-emerald-"] *):not([class*="bg-rose-"] *):not([class*="bg-amber-"] *) {
            color: #3e231c !important;
        }

        .layout main :is([class~="text-zinc-100"], [class~="text-zinc-200"]):not(.dashboard-welcome *):not(.hero-brown *) {
            color: #3e231c !important;
        }
        .layout main :is([class~="text-zinc-300"], [class~="text-zinc-400"]):not(.dashboard-welcome *):not(.hero-brown *) {
            color: #633b30 !important;
        }
        .layout main :is([class~="text-zinc-500"]):not(.dashboard-welcome *):not(.hero-brown *) {
            color: #7d5245 !important;
        }
        .layout main :is([class~="text-zinc-600"]):not(.dashboard-welcome *):not(.hero-brown *) {
            color: #9b7062 !important;
        }

        /* Kontras tinggi teks aksen (amber/emerald/sky/rose) di latar beige & putih */
        .layout main :is([class~="text-amber-400"], [class~="text-amber-300"]):not(.dashboard-welcome *):not(.hero-brown *) {
            color: #7c4a15 !important;
        }
        .layout main :is([class~="text-emerald-400"], [class~="text-emerald-300"]):not(.dashboard-welcome *):not(.hero-brown *) {
            color: #047857 !important;
        }
        .layout main :is([class~="text-sky-400"], [class~="text-sky-300"]):not(.dashboard-welcome *):not(.hero-brown *) {
            color: #0369a1 !important;
        }
        .layout main :is([class~="text-rose-400"], [class~="text-rose-300"]):not(.dashboard-welcome *):not(.hero-brown *) {
            color: #be123c !important;
        }

        /* Form Input & Select */
        .layout main :is(input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="file"]), select, textarea) {
            background-color: #ffffff !important;
            border: 1px solid #d9c4ab !important;
            color: #3e231c !important;
            box-shadow: 0 1px 3px rgba(62, 35, 28, 0.04) !important;
        }
        .layout main :is(input, select, textarea)::placeholder {
            color: #9b7062 !important;
        }
        .layout main :is(input, select, textarea):focus {
            border-color: #3e231c !important;
            background-color: #ffffff !important;
            box-shadow: 0 0 0 3px rgba(217, 196, 171, 0.45) !important;
        }

        /* Tabel */
        .layout main table {
            background-color: #ffffff !important;
        }
        .layout main div[class*="rounded-2xl"]:has(table),
        .layout main div[class*="rounded-xl"]:has(table),
        .layout main div:has(> .overflow-x-auto > table),
        .layout main div:has(> table) {
            border: 1.5px solid #b59777 !important;
            box-shadow: 0 14px 34px -6px rgba(62, 35, 28, 0.24), 0 6px 14px -4px rgba(62, 35, 28, 0.14) !important;
        }
        .layout main div[class*="rounded-2xl"]:has(table) > div:first-child:not(.overflow-x-auto):not([class*="overflow-"]),
        .layout main div:has(> .overflow-x-auto > table) > div:first-child:not(.overflow-x-auto) {
            background-color: #f5ebe0 !important;
            border-bottom: 1.5px solid #d9c4ab !important;
        }
        .layout main table thead,
        .layout main table thead tr {
            background-color: #4e2e25 !important;
        }
        .layout main table thead th,
        .layout main table th {
            background-color: #4e2e25 !important;
            color: #f5ebe0 !important;
            border-bottom: 2px solid #3e231c !important;
            font-weight: 700 !important;
            text-align: center !important;
            vertical-align: middle !important;
            white-space: nowrap;
        }
        .layout main table tbody tr {
            background-color: #ffffff !important;
            border-bottom: 1px solid #d9c4ab !important;
        }
        .layout main table tbody tr:hover {
            background-color: #f8f3ed !important;
        }
        .layout main table tbody td {
            color: #3e231c !important;
            border-bottom: 1px solid #d9c4ab !important;
        }

        /* Dashboard Welcome Banner */
        .layout main .dashboard-welcome {
            border: 1px solid #d9c4ab !important;
            background: linear-gradient(135deg, #3e231c 0%, #4d2c23 60%, #5e362c 100%) !important;
            box-shadow: 0 12px 28px -6px rgba(62, 35, 28, 0.28) !important;
        }
        .layout main .dashboard-welcome h2,
        .layout main .dashboard-welcome strong {
            color: #ffffff !important;
        }
        .layout main .dashboard-welcome p {
            color: #d9c4ab !important;
        }
        .layout main .dashboard-recent > div:first-child {
            background: #ffffff !important;
            border-bottom: 1px solid #d9c4ab !important;
        }

        /* Tombol Sekunder */
        .layout main a:where([class*="bg-zinc-800"], [class*="bg-zinc-900"]):not([class*="from-"]):not([class*="bg-emerald-"]):not([class*="bg-amber-"]):not([class*="bg-rose-"]),
        .layout main button:where([class*="bg-zinc-800"], [class*="bg-zinc-900"]):not([class*="from-"]):not([class*="bg-emerald-"]):not([class*="bg-amber-"]):not([class*="bg-rose-"]) {
            background-color: #d9c4ab !important;
            border-color: #c4ac91 !important;
            color: #3e231c !important;
            font-weight: 600 !important;
        }
        .layout main a:where([class*="bg-zinc-800"], [class*="bg-zinc-900"]):hover,
        .layout main button:where([class*="bg-zinc-800"], [class*="bg-zinc-900"]):hover {
            background-color: #c4ac91 !important;
            color: #3e231c !important;
        }

        /* Paginator */
        nav[role="navigation"] a {
            background: #ffffff !important;
            color: #3e231c !important;
            border: 1px solid #d9c4ab !important;
        }
        nav[role="navigation"] a:hover {
            background: #d9c4ab !important;
            color: #3e231c !important;
            border-color: #3e231c !important;
        }
        nav[role="navigation"] span[aria-current="page"] > span {
            background: #3e231c !important;
            color: #d9c4ab !important;
            border-color: #3e231c !important;
        }
        nav[role="navigation"] > div:first-child {
            color: #633b30 !important;
        }

        /* ─── TEXT OVERFLOW GLOBAL FIXES ─── */
        table { min-width: 0; }
        td, th {
            overflow-wrap: break-word;
            word-break: break-word;
        }
        td:last-child, th:last-child,
        td .whitespace-nowrap, th .whitespace-nowrap {
            word-break: normal;
            overflow-wrap: normal;
        }

        /* ─── NATIVE DATE INPUT & CALENDAR ICON ─── */
        input[type="date"] {
            color-scheme: light !important;
        }
        input[type="date"]::-webkit-calendar-picker-indicator {
            cursor: pointer;
            filter: none !important;
            opacity: 0.75 !important;
        }
        /* Kolom tabel dengan teks panjang */
        .td-truncate {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        /* Semua teks yang melebihi container */
        .text-clamp-1 {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .text-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        /* Dashboard KPI &mdash; nilai Rupiah agar tidak melebar */
        .dashboard-kpi .text-lg,
        .dashboard-kpi .text-2xl {
            word-break: break-all;
            overflow-wrap: anywhere;
        }

        /* ─── OVERLAY (mobile) ─── */
        #overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(25, 17, 12, 0.75);
            backdrop-filter: blur(4px);
            z-index: 199;
        }

        /* ─── PAGE ANIMATION ─── */
        .page-body { animation: fadeUp 0.18s ease-out; }        @keyframes fadeUp {
            from { opacity:0; transform:translateY(5px); }
            to   { opacity:1; transform:translateY(0); }
        }

        /* ─── PRINT ─── */
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; color: black !important; }
            .layout { display: block; height: auto; overflow: visible; }
            #sidebar { display: none !important; }
            .main-area { height: auto; overflow: visible; }
            .content-scroll { overflow: visible; }
        }

        @media (max-width: 767px) {
            .topbar { padding: 0 1rem; height: 58px; min-height: 58px; max-height: 58px; }
            .sidebar-brand { padding: 0 0.875rem; height: 58px; min-height: 58px; max-height: 58px; }
            .page-content { padding: 1rem !important; }
            .page-footer { padding: 0.75rem 1rem !important; flex-direction: column; align-items: flex-start !important; gap: 0.25rem !important; }
            .flash-messages { padding: 0.75rem 1rem 0 !important; }
            .hidden-xs { display: none !important; }
            /* Tabel responsive di mobile */
            .overflow-x-auto { -webkit-overflow-scrolling: touch; }
        }
    </style>
</head>
<body>

{{-- Mobile Overlay --}}
<div id="overlay" onclick="closeSidebar()"></div>

<div class="layout">

    {{-- ═══════════════════════════
         SIDEBAR (ONE, not doubled)
         ═══════════════════════════ --}}
    <aside id="sidebar">

        {{-- Brand --}}
        <div class="sidebar-brand">
            <div style="display:flex;align-items:center;gap:0.75rem;">
                <div style="width:38px;height:38px;border-radius:10px;background:#d9c4ab;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 16px rgba(0,0,0,0.25);flex-shrink:0;">
                    <svg style="width:20px;height:20px;" fill="none" stroke="#3e231c" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 8h1a4 4 0 0 1 0 8h-1M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8zM6 1v3M10 1v3M14 1v3"/>
                    </svg>
                </div>
                <div>
                    <div style="font-weight:800;font-size:13px;color:#ffffff;letter-spacing:-0.02em;display:flex;align-items:center;gap:5px;">
                        HALF KOPI
                        <span style="font-size:9px;padding:1px 5px;border-radius:4px;background:rgba(217,196,171,0.2);color:#d9c4ab;border:1px solid #d9c4ab;font-weight:700;">WMS</span>
                    </div>
                    <div style="font-size:10px;color:#d9c4ab;margin-top:1px;">Sistem Manajemen Gudang</div>
                </div>
            </div>
            <button type="button" class="sidebar-close-btn" onclick="closeSidebar()" aria-label="Tutup Menu" title="Tutup Menu">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        @php
            $currentUser = auth()->user();
            $isSuperAdmin = $currentUser->isSuperAdmin();
            $isAdminGudang = $currentUser->isAdmin();
            $roleTitle = match ($currentUser->role) {
                'admin_utama', 'admin' => 'Admin Utama',
                'admin_gudang' => 'Admin Gudang',
                'kasir' => 'Kasir POS',
                default => 'Admin Outlet',
            };
            $userLocation = $currentUser->location ?? ($isAdminGudang ? 'Gudang Utama (Pusat)' : 'Outlet Cibeber');
        @endphp

        {{-- User Card --}}
        <div class="sidebar-user">
            <div style="padding:0.65rem 0.75rem;border-radius:12px;background:rgba(255,255,255,0.06);border:1px solid rgba(217,196,171,0.22);box-shadow:inset 0 1px 0 rgba(255,255,255,0.06);">
                <div style="display:flex;align-items:center;gap:0.65rem;">
                    <div style="width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,#f5ebe0,#d9c4ab);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;color:#3e231c;flex-shrink:0;box-shadow:0 2px 6px rgba(0,0,0,0.2);">
                        {{ strtoupper(substr($currentUser->name, 0, 1)) }}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                            <div style="font-size:12px;font-weight:700;color:#ffffff;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $currentUser->name }}</div>
                            @if($isAdminGudang)
                                <span style="font-size:8.5px;padding:2px 6px;border-radius:9999px;background:rgba(245,158,11,0.16);color:#fcd34d;border:1px solid rgba(245,158,11,0.38);font-weight:800;letter-spacing:0.04em;flex-shrink:0;">GUDANG</span>
                            @else
                                <span style="font-size:8.5px;padding:2px 6px;border-radius:9999px;background:rgba(52,211,153,0.16);color:#6ee7b7;border:1px solid rgba(52,211,153,0.38);font-weight:800;letter-spacing:0.04em;flex-shrink:0;">OUTLET</span>
                            @endif
                        </div>
                        <div style="font-size:10.5px;color:#d9c4ab;display:flex;align-items:center;gap:5px;margin-top:2px;">
                            <span style="width:6px;height:6px;border-radius:50%;background:{{ $isAdminGudang ? '#fbbf24' : '#34d399' }};display:inline-block;flex-shrink:0;"></span>
                            <span>{{ $roleTitle }}</span>
                        </div>
                    </div>
                </div>
                <div style="margin-top:0.5rem;padding-top:0.45rem;border-top:1px solid rgba(217,196,171,0.14);display:flex;align-items:center;gap:5px;font-size:10px;color:#f5ebe0;overflow:hidden;">
                    <svg width="11" height="11" fill="none" stroke="#d9c4ab" stroke-width="2.2" viewBox="0 0 24 24" style="flex-shrink:0;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $userLocation }}</span>
                </div>
            </div>
        </div>

        {{-- Navigation (SCROLLABLE) --}}
        <nav class="sidebar-nav">

            <div class="nav-section-label">Menu Utama</div>

            <a href="{{ route('dashboard') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Dasbor {{ $isAdminGudang ? 'Utama' : 'Outlet' }}
            </a>

            <a href="{{ route('items.index') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('items.*') ? 'active' : '' }}"
               style="justify-content:space-between;gap:6px;">
                <span style="display:flex;align-items:center;gap:0.55rem;min-width:0;white-space:nowrap;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $isAdminGudang ? 'Katalog Bahan Baku' : 'Stok Bahan Outlet' }}</span>
                </span>
                @if(($globalLowStockCount ?? 0) > 0)
                    <span style="font-size:9px;font-weight:700;padding:1px 6px;border-radius:9999px;background:rgba(244,63,94,0.18);color:#fda4af;border:1px solid rgba(244,63,94,0.35);white-space:nowrap;flex-shrink:0;">{{ $globalLowStockCount }} Restock</span>
                @endif
            </a>

            <div class="nav-section-label">{{ $isAdminGudang ? 'Operasional Gudang' : 'Operasional Outlet' }}</div>

            <a href="{{ route('stock-in.index') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('stock-in.*') ? 'active' : '' }}" style="justify-content:space-between;">
                <span style="display:flex;align-items:center;gap:0.6rem;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                    Stok Masuk
                </span>
                <span class="sub">Penerimaan</span>
            </a>

            <a href="{{ route('stock-out.index') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('stock-out.*') ? 'active' : '' }}" style="justify-content:space-between;">
                <span style="display:flex;align-items:center;gap:0.6rem;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                    Stok Keluar
                </span>
                <span class="sub">Pemakaian</span>
            </a>

            <a href="{{ route('adjustments.index') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('adjustments.*') ? 'active' : '' }}" style="justify-content:space-between;">
                <span style="display:flex;align-items:center;gap:0.6rem;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    Opname Stok
                </span>
                <span class="sub">Hitung Fisik</span>
            </a>

            <div class="nav-section-label">Laporan & Rekap</div>

            <a href="{{ route('reports.index') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                {{ $isAdminGudang ? 'Laporan Mutasi Stok' : 'Laporan Stok Outlet' }}
            </a>

            @if($isAdminGudang)
            <div class="nav-section-label" style="color:rgba(217,119,6,0.65);border-top:1px solid rgba(63,63,70,0.4);padding-top:0.875rem;margin-top:0.5rem;">Pengaturan Admin Gudang</div>

            <a href="{{ route('categories.index') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                Kategori Bahan
            </a>

            <a href="{{ route('suppliers.index') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Pemasok (Supplier)
            </a>

            @if($isSuperAdmin)
            <a href="{{ route('users.index') }}" onclick="if(window.innerWidth<1024)closeSidebar()"
               class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                Kelola Pengguna
            </a>
            @endif
            @endif

        </nav>

        {{-- Logout & Switch POS --}}
        <div class="sidebar-footer" style="display:flex;flex-direction:column;gap:0.4rem;">
            @if($currentUser->canAccessPos())
            <a href="{{ route('pos.index') }}"
               style="width:100%;display:flex;align-items:center;justify-content:center;gap:0.5rem;padding:0.45rem;border-radius:8px;font-size:11.5px;font-weight:700;color:#3e231c;background:#d9c4ab;text-decoration:none;transition:all 0.15s;"
               onmouseover="this.style.background='#ffffff';"
               onmouseout="this.style.background='#d9c4ab';">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                Buka POS (Kasir)
            </a>
            @endif
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        style="width:100%;display:flex;align-items:center;justify-content:center;gap:0.5rem;padding:0.5rem;border-radius:8px;font-size:12px;font-weight:600;color:#71717a;background:none;border:1px solid transparent;cursor:pointer;transition:all 0.15s;"
                        onmouseover="this.style.color='#f87171';this.style.background='rgba(239,68,68,0.07)';this.style.borderColor='rgba(239,68,68,0.15)';"
                        onmouseout="this.style.color='#71717a';this.style.background='none';this.style.borderColor='transparent';">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Keluar dari Sistem
                </button>
            </form>
        </div>
    </aside>

    {{-- ═════════════════════════════════════════════════════════════════════
         TOMBOL TOGGLE BERSIMBOL DI TENGAH PERBATASAN SIDEBAR & LAMAN UTAMA
         ═════════════════════════════════════════════════════════════════════ --}}
    <button id="sidebarEdgeBtn" type="button" onclick="toggleSidebar(event)"
            class="sidebar-edge-toggle no-print"
            title="Tutup Sidebar"
            aria-label="Tutup / Buka Sidebar">
        <svg id="sidebarEdgeIcon" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
    </button>

    {{-- ═══════════════
         MAIN AREA
         ═══════════════ --}}
    <div class="main-area">

        {{-- Topbar --}}
        <header class="topbar no-print">
            {{-- Tombol Mobile & Tablet --}}
            <button type="button" class="hamburger" onclick="openSidebar()" aria-label="Buka Menu Navigasi" title="Buka Menu">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div style="flex:1;"></div>

            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                <div style="display:flex;align-items:center;gap:7px;padding:6px 14px;border-radius:9px;background:#3e231c;color:#d9c4ab;font-size:11.5px;font-weight:700;border:1px solid #d9c4ab;letter-spacing:0.01em;" class="shadow-sm">
                    <svg width="14" height="14" fill="none" stroke="#d9c4ab" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span id="realtimeClock" style="font-variant-numeric: tabular-nums;color:#d9c4ab;">-- : -- : --</span>
                </div>
            </div>
        </header>

        {{-- Flash Messages --}}
        @if(session('success') || session('error') || session('warning'))
        <div style="padding:10px 20px 0;" class="no-print flash-messages">
            @if(session('success'))
                <div id="flash-ok" style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-radius:10px;background:rgba(20,53,35,0.7);border:1px solid rgba(16,185,129,0.3);color:#a7f3d0;font-size:12px;font-weight:500;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <svg width="14" height="14" fill="none" stroke="#34d399" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        {{ session('success') }}
                    </div>
                    <button onclick="this.parentElement.remove()" style="background:none;border:none;color:#34d399;cursor:pointer;opacity:0.6;font-size:16px;line-height:1;padding:0 2px;">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-radius:10px;background:rgba(65,22,22,0.7);border:1px solid rgba(244,63,94,0.3);color:#fecdd3;font-size:12px;font-weight:500;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <svg width="14" height="14" fill="none" stroke="#f87171" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        {{ session('error') }}
                    </div>
                    <button onclick="this.parentElement.remove()" style="background:none;border:none;color:#f87171;cursor:pointer;opacity:0.6;font-size:16px;line-height:1;padding:0 2px;">&times;</button>
                </div>
            @endif
            @if(session('warning'))
                <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-radius:10px;background:rgba(68,43,18,0.7);border:1px solid rgba(245,158,11,0.3);color:#fef3c7;font-size:12px;font-weight:500;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <svg width="14" height="14" fill="none" stroke="#f59e0b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        {{ session('warning') }}
                    </div>
                    <button onclick="this.parentElement.remove()" style="background:none;border:none;color:#f59e0b;cursor:pointer;opacity:0.6;font-size:16px;line-height:1;padding:0 2px;">&times;</button>
                </div>
            @endif
        </div>
        @endif

        {{-- Page Content --}}
        <div class="content-scroll">
            <main class="page-body page-content" style="padding:1.75rem 2rem;max-width:1440px;width:100%;margin:0 auto;">
                @yield('content')
            </main>
            <footer class="no-print page-footer" style="padding:0.75rem 2rem;border-top:1px solid #c4ac91;font-size:11px;color:#633b30;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;background:#d9c4ab;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <span style="font-weight:700;color:#3e231c;">HALF KOPI WMS</span>
                    <span>&bull;</span>
                    <span>Sistem Manajemen Inventori Gudang</span>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <span style="display:flex;align-items:center;gap:4px;"><span style="width:6px;height:6px;border-radius:50%;background:#34d399;display:inline-block;"></span>Sistem Aktif</span>
                    <span>&bull;</span>
                    <span>&copy; {{ date('Y') }} Half Kopi Enterprise</span>
                </div>
            </footer>
        </div>

    </div>{{-- end .main-area --}}

</div>{{-- end .layout --}}

<style>
    @media (max-width: 767px) {
        .btn-desktop { display: none !important; }
    }
</style>

<script>
    function openSidebar() {
        document.getElementById('sidebar').classList.add('open');
        document.getElementById('overlay').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    function closeSidebar() {
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('overlay').style.display = 'none';
        document.body.style.overflow = '';
    }

    // Toggle Buka / Tutup Sidebar (Desktop & Mobile)
    function toggleSidebar(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const isDesktop = window.innerWidth >= 1024;
        if (isDesktop) {
            document.body.classList.toggle('sidebar-collapsed');
            const isCollapsed = document.body.classList.contains('sidebar-collapsed');
            try { localStorage.setItem('halfkopi_sidebar_collapsed', isCollapsed ? '1' : '0'); } catch(err){}
            updateSidebarEdgeUI(isCollapsed);
        } else {
            const sidebar = document.getElementById('sidebar');
            if (sidebar.classList.contains('open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        }
    }

    function updateSidebarEdgeUI(isCollapsed) {
        const icon = document.getElementById('sidebarEdgeIcon');
        const btn = document.getElementById('sidebarEdgeBtn');
        if (!icon) return;

        if (isCollapsed) {
            // Ketika sidebar tertutup: tombol menampilkan simbol panah ke kanan (buka »)
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>';
            if (btn) btn.setAttribute('title', 'Buka Sidebar');
        } else {
            // Ketika sidebar terbuka: tombol menampilkan simbol panah ke kiri (tutup «)
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>';
            if (btn) btn.setAttribute('title', 'Tutup Sidebar');
        }
    }

    // Default: Pastikan sidebar terbuka dan pulih
    try {
        if (!sessionStorage.getItem('sidebar_restored_default')) {
            localStorage.removeItem('halfkopi_sidebar_collapsed');
            sessionStorage.setItem('sidebar_restored_default', '1');
            document.body.classList.remove('sidebar-collapsed');
        } else if (window.innerWidth >= 1024 && localStorage.getItem('halfkopi_sidebar_collapsed') === '1') {
            document.body.classList.add('sidebar-collapsed');
            document.addEventListener('DOMContentLoaded', function() {
                updateSidebarEdgeUI(true);
            });
        }
    } catch(e) {}

    // Auto-dismiss success flash after 5s
    setTimeout(function() {
        var el = document.getElementById('flash-ok');
        if (el) { el.style.transition='opacity 0.4s'; el.style.opacity='0'; setTimeout(function(){el.remove();},400); }
    }, 5000);

    // Realtime Clock
    function updateRealtimeClock() {
        const el = document.getElementById('realtimeClock');
        if (!el) return;
        const now = new Date();
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const day = days[now.getDay()];
        const date = String(now.getDate()).padStart(2, '0');
        const month = months[now.getMonth()];
        const year = now.getFullYear();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        el.textContent = `${day}, ${date} ${month} ${year} • ${hours}:${minutes}:${seconds} WIB`;
    }
    updateRealtimeClock();
    setInterval(updateRealtimeClock, 1000);

    // Dukungan Input Desimal Koma (cth: 0,5 dan 2,25 otomatis dinormalisasi ke format desimal)
    document.addEventListener('keydown', function(e) {
        if (e.target && e.target.type === 'number' && (e.key === ',' || e.key === 'Decimal')) {
            const start = e.target.selectionStart;
            const end = e.target.selectionEnd;
            if (!e.target.value.includes('.')) {
                e.preventDefault();
                const val = e.target.value;
                e.target.value = val.substring(0, start) + '.' + val.substring(end);
                e.target.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    }, true);
</script>

@stack('scripts')
</body>
</html>
