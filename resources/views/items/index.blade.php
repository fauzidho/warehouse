@extends('layouts.app')

@section('title', 'Katalog Bahan Baku')
@section('page-title', 'Bahan Baku')
@section('page-subtitle', 'Katalog dan persediaan bahan baku gudang & outlet')

@section('content')
@php
    $currUser = auth()->user();
    $isAdminGudang = $currUser->isAdmin();
    $userAssignedLoc = $currUser->location ?? ($isAdminGudang ? 'Gudang Utama (Pusat)' : 'Outlet Cibeber');
    $selectedLocation = !$isAdminGudang ? $userAssignedLoc : request('location', 'all');
    $availableLocations = [
        'all' => 'Semua Lokasi',
        'Gudang Utama (Pusat)' => 'Gudang Utama (Pusat)',
        'Outlet Cibeber' => 'Outlet Cibeber',
        'Outlet Temu Putih' => 'Outlet Temu Putih',
        'Outlet Taman' => 'Outlet Taman',
        'Outlet Metro' => 'Outlet Metro',
        'Outlet Warnas' => 'Outlet Warnas',
    ];
    $hasActiveFilter = request()->hasAny(['search', 'category', 'status']) || ($isAdminGudang && request('location') && request('location') !== 'all');
@endphp

<div class="space-y-5">
    {{-- Hero Banner (Cokelat Tua & Beige) --}}
    <div class="hero-brown relative overflow-hidden rounded-2xl p-6 sm:p-7"
        style="background:linear-gradient(125deg, #3e231c 0%, #4f2e25 58%, #653c30 100%); border:1px solid #c4ac91; box-shadow:0 12px 28px -8px rgba(62,35,28,0.32);">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-4 max-w-2xl relative z-10">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-widest" style="color:#d9c4ab;">
                        HALF KOPI &bull; MANAJEMEN GUDANG
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight mt-1" style="color:#ffffff;">
                        Bahan Baku
                    </h2>
                    <p class="text-xs mt-1.5" style="color:rgba(245,235,224,0.88);">
                        @if($isAdminGudang)
                            Pantau katalog &amp; persediaan bahan pada 1 Gudang Utama dan 5 Outlet ({{ $selectedLocation === 'all' ? 'Semua Lokasi' : $selectedLocation }}).
                        @else
                            Menampilkan stok bahan baku khusus untuk <strong style="color:#ffffff;">{{ $userAssignedLoc }}</strong>.
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if($isAdminGudang)
                        <a href="{{ route('items.create') }}"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold transition-all shadow-sm"
                            style="background:#d9c4ab; color:#3e231c; text-decoration:none;"
                            onmouseover="this.style.background='#f5ebe0';"
                            onmouseout="this.style.background='#d9c4ab';">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            Tambah Bahan
                        </a>

                        <button type="button" onclick="openExcelImportModal()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
                            style="background:rgba(217,196,171,0.12); color:#fdfbf9; border:1px solid rgba(217,196,171,0.45);"
                            onmouseover="this.style.background='rgba(217,196,171,0.22)';"
                            onmouseout="this.style.background='rgba(217,196,171,0.12)';">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                            </svg>
                            Impor Excel
                        </button>
                    @endif

                    <button type="button" onclick="exportCurrentTableToExcel()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
                        style="background:rgba(217,196,171,0.12); color:#fdfbf9; border:1px solid rgba(217,196,171,0.45);"
                        onmouseover="this.style.background='rgba(217,196,171,0.22)';"
                        onmouseout="this.style.background='rgba(217,196,171,0.12)';"
                        title="Ekspor katalog halaman ini ke Excel">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Ekspor Halaman
                    </button>
                </div>
            </div>

            {{-- Ilustrasi Kemasan Kopi Half Kopi (Cokelat & Beige) --}}
            <div class="hidden md:flex items-center justify-end shrink-0 pr-2">
                <svg width="168" height="114" viewBox="0 0 168 114" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <circle cx="96" cy="54" r="46" fill="#d9c4ab" fill-opacity="0.22"/>
                    <path d="M18 106C28 84 52 72 86 72C120 72 146 84 158 106H18Z" fill="#b78a5d"/>
                    <path d="M52 24H106L113 94H45L52 24Z" fill="#fdf6ec" stroke="#d9c4ab" stroke-width="2"/>
                    <path d="M50 24L54 14H104L108 24H50Z" fill="#d9c4ab"/>
                    <rect x="57" y="42" width="44" height="36" rx="5" fill="#3e231c"/>
                    <text x="79" y="65" text-anchor="middle" fill="#f5ebe0" font-size="15" font-weight="800" font-family="Plus Jakarta Sans, sans-serif">HC</text>
                    <path d="M113 55C124 41 140 36 150 42C143 57 128 63 113 55Z" fill="#d9c4ab"/>
                    <path d="M112 68C124 62 138 64 144 74C132 80 119 77 112 68Z" fill="#c4ac91"/>
                    <ellipse cx="105" cy="96" rx="8" ry="5" transform="rotate(-18 105 96)" fill="#4f2e25"/>
                    <ellipse cx="122" cy="99" rx="7" ry="4.5" transform="rotate(14 122 99)" fill="#3e231c"/>
                </svg>
            </div>
        </div>
    </div>

    {{-- Quick Location Pills / Locked Outlet Info --}}
    <div style="background:#ffffff; border:1px solid #d9c4ab; border-radius:16px; padding:1rem 1.25rem; box-shadow:0 4px 18px rgba(62,35,28,0.05);">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2.5">
            <div class="flex items-center gap-2">
                <span style="width:8px; height:8px; border-radius:9999px; background:#3e231c; display:inline-block;"></span>
                <span class="text-[11px] font-extrabold uppercase tracking-wider" style="color:#3e231c;">
                    Filter Cepat Lokasi Gudang &amp; 5 Outlet
                </span>
            </div>
            @if(!$isAdminGudang)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold"
                    style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; border-radius:8px;">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Terkunci ke {{ $userAssignedLoc }}
                </span>
            @else
                <span class="text-[11px] font-medium" style="color:#7d5245;">1 Gudang Utama + 5 Outlet</span>
            @endif
        </div>

        @if($isAdminGudang)
            <div class="flex flex-wrap items-center gap-2">
                @foreach($availableLocations as $locKey => $locLabel)
                    @php $isActive = $selectedLocation === $locKey || ($locKey === 'all' && empty(request('location'))); @endphp
                    <a href="{{ route('items.index', array_merge(request()->query(), ['location' => $locKey])) }}"
                        class="px-3 py-1.5 text-xs font-bold transition-all inline-flex items-center gap-1.5 whitespace-nowrap"
                        style="{{ $isActive
                            ? 'background:#3e231c; color:#ffffff; border:1px solid #3e231c; border-radius:10px; text-decoration:none; box-shadow:0 3px 10px rgba(62,35,28,0.2);'
                            : 'background:#fdfbf9; color:#3e231c; border:1px solid #d9c4ab; border-radius:10px; text-decoration:none;' }}">
                        <span>{{ $locKey === 'all' ? '🌐' : (str_contains($locKey, 'Utama') ? '🏢' : '☕') }}</span>
                        <span>{{ $locLabel }}</span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="p-3 flex items-center justify-between text-xs"
                style="background:#fdfbf9; border:1px solid #d9c4ab; border-radius:10px; color:#3e231c;">
                <div class="flex items-center gap-2">
                    <span>📍</span>
                    <span>Anda bertugas di <strong>{{ $userAssignedLoc }}</strong>. Stok di bawah disaring khusus untuk outlet Anda.</span>
                </div>
            </div>
        @endif
    </div>

    {{-- Search & Filter Bar --}}
    <div style="background:#ffffff; border:1px solid #d9c4ab; border-radius:16px; padding:1rem 1.25rem; box-shadow:0 4px 18px rgba(62,35,28,0.05);">
        <form method="GET" action="{{ route('items.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label class="block text-[11px] font-bold mb-1" style="color:#633b30;">Cari bahan</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau deskripsi..."
                    class="w-full rounded-xl px-3.5 py-2 text-xs">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold mb-1" style="color:#633b30;">Lokasi</label>
                <select name="location" {{ !$isAdminGudang ? 'disabled' : '' }}
                    class="w-full rounded-xl px-3 py-2 text-xs {{ !$isAdminGudang ? 'opacity-70 cursor-not-allowed' : '' }}">
                    @if($isAdminGudang)
                        @foreach($availableLocations as $locKey => $locLabel)
                            <option value="{{ $locKey }}" {{ ($selectedLocation === $locKey || ($locKey === 'all' && !request('location'))) ? 'selected' : '' }}>
                                {{ $locLabel }}
                            </option>
                        @endforeach
                    @else
                        <option value="{{ $userAssignedLoc }}" selected>{{ $userAssignedLoc }}</option>
                    @endif
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold mb-1" style="color:#633b30;">Kategori</label>
                <select name="category" class="w-full rounded-xl px-3 py-2 text-xs">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold mb-1" style="color:#633b30;">Status stok</label>
                <select name="status" class="w-full rounded-xl px-3 py-2 text-xs">
                    <option value="">Semua status</option>
                    <option value="low" {{ request('status') == 'low' ? 'selected' : '' }}>Menipis (&le; Min)</option>
                    <option value="out" {{ request('status') == 'out' ? 'selected' : '' }}>Habis (0)</option>
                    <option value="safe" {{ request('status') == 'safe' ? 'selected' : '' }}>Aman</option>
                </select>
            </div>

            <div class="lg:col-span-1">
                <button type="submit"
                    class="w-full py-2 px-3 rounded-xl text-xs font-bold cursor-pointer transition-all"
                    style="background:#3e231c; color:#ffffff; border:1px solid #2a1712;">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    {{-- Count & View Mode Switcher (Kartu | Daftar) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 text-xs">
            <span class="font-extrabold" style="color:#3e231c;">
                {{ $items->total() }} bahan
            </span>
            @if($hasActiveFilter)
                <a href="{{ route('items.index') }}" class="font-semibold underline" style="color:#633b30;">
                    Atur ulang
                </a>
            @endif
        </div>

        <div class="inline-flex items-center p-1"
            style="background:#fdfbf9; border:1px solid #c4ac91; border-radius:12px;">
            <button type="button" id="btnViewCard" onclick="setCatalogView('card')"
                class="px-3 py-1.5 text-xs font-bold transition-all cursor-pointer"
                style="border-radius:8px; background:#3e231c; color:#ffffff; border:none;">
                Kartu
            </button>
            <button type="button" id="btnViewList" onclick="setCatalogView('list')"
                class="px-3 py-1.5 text-xs font-bold transition-all cursor-pointer"
                style="border-radius:8px; background:transparent; color:#633b30; border:none;">
                Daftar
            </button>
        </div>
    </div>

    {{-- MODE 1: TAMPILAN KARTU (DEFAULT) --}}
    <div id="catalogCardView">
        @if($items->isEmpty())
            <div class="py-12 px-4 text-center"
                style="background:#ffffff; border:1px solid #d9c4ab; border-radius:16px; color:#633b30;">
                <p class="text-sm font-bold" style="color:#3e231c;">Tidak ada bahan baku yang ditemukan</p>
                <p class="text-xs mt-1" style="color:#7d5245;">Ubah kata kunci pencarian atau atur ulang filter lokasi dan kategori.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($items as $item)
                    @php
                        $isOut = $item->current_stock <= 0;
                        $isLow = $item->current_stock <= $item->minimum_stock && !$isOut;
                        $fmtCurrentStock = (float)$item->current_stock == (int)$item->current_stock
                            ? number_format($item->current_stock, 0, ',', '.')
                            : rtrim(rtrim(number_format($item->current_stock, 2, ',', '.'), '0'), ',');
                        $fmtMinStock = (float)$item->minimum_stock == (int)$item->minimum_stock
                            ? number_format($item->minimum_stock, 0, ',', '.')
                            : rtrim(rtrim(number_format($item->minimum_stock, 2, ',', '.'), '0'), ',');

                        $itemLocation = $selectedLocation !== 'all' ? $selectedLocation : ($item->location ?? 'Gudang Utama (Pusat)');

                        if ($isOut) {
                            $progressPct = 0;
                            $barColor = '#e11d48';
                            $qtyColor = '#be123c';
                            $statusLabel = 'Habis';
                            $statusStyle = 'background:#fff1f2; color:#be123c; border:1px solid #fecdd3;';
                            $dotColor = '#e11d48';
                        } elseif ($isLow) {
                            $ratio = $item->minimum_stock > 0 ? ($item->current_stock / ($item->minimum_stock * 2)) * 100 : 35;
                            $progressPct = min(100, max(15, round($ratio)));
                            $barColor = '#b45309';
                            $qtyColor = '#b45309';
                            $statusLabel = 'Menipis';
                            $statusStyle = 'background:#fef3c7; color:#92400e; border:1px solid #fde68a;';
                            $dotColor = '#d97706';
                        } else {
                            $ratio = $item->minimum_stock > 0 ? ($item->current_stock / ($item->minimum_stock * 2)) * 100 : 100;
                            $progressPct = min(100, max(45, round($ratio)));
                            $barColor = '#3e231c';
                            $qtyColor = '#3e231c';
                            $statusLabel = 'Aman';
                            $statusStyle = 'background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0;';
                            $dotColor = '#10b981';
                        }
                    @endphp

                    <div class="flex flex-col justify-between p-4 transition-all hover:shadow-md"
                        style="background:#ffffff; border:1.5px solid #d9c4ab; border-radius:16px; box-shadow:0 3px 12px rgba(62,35,28,0.05);">
                        <div>
                            {{-- Top Row: Category Icon + Name + Status --}}
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="w-9 h-9 flex items-center justify-center shrink-0"
                                        style="background:#f5ebe0; border:1px solid #d9c4ab; border-radius:10px; color:#3e231c;">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-semibold truncate" style="color:#7d5245;">
                                            {{ $item->category->name }}
                                        </div>
                                        <h3 class="text-sm font-extrabold leading-snug line-clamp-2" style="color:#3e231c;" title="{{ $item->name }}">
                                            {{ $item->name }}
                                        </h3>
                                    </div>
                                </div>

                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold whitespace-nowrap shrink-0"
                                    style="{{ $statusStyle }} border-radius:9999px;">
                                    <span style="width:6px; height:6px; border-radius:9999px; background:{{ $dotColor }}; display:inline-block;"></span>
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            {{-- Stock Value & Progress Bar --}}
                            <div class="mt-4">
                                <div class="flex items-baseline justify-between gap-2">
                                    <div class="text-xl font-black tracking-tight" style="color:{{ $qtyColor }};">
                                        {{ $fmtCurrentStock }} <span class="text-sm font-bold">{{ $item->unit }}</span>
                                    </div>
                                    <div class="text-[11px] font-medium whitespace-nowrap" style="color:#7d5245;">
                                        Min. {{ $fmtMinStock }} {{ $item->unit }}
                                    </div>
                                </div>

                                <div class="mt-2 w-full overflow-hidden" style="height:6px; background:#efe4d6; border-radius:9999px;">
                                    <div style="width:{{ $progressPct }}%; height:100%; background:{{ $barColor }}; border-radius:9999px;"></div>
                                </div>
                            </div>

                            {{-- Location & Cost Price --}}
                            <div class="mt-3.5 grid grid-cols-2 gap-2 text-[11px]">
                                <div class="min-w-0">
                                    <div style="color:#7d5245;">Lokasi</div>
                                    <div class="font-semibold truncate mt-0.5" style="color:#3e231c;" title="{{ $itemLocation }}">
                                        {{ $itemLocation }}
                                    </div>
                                </div>
                                <div class="text-right min-w-0">
                                    <div style="color:#7d5245;">Harga beli / {{ $item->unit }}</div>
                                    <div class="font-bold mt-0.5 whitespace-nowrap" style="color:#3e231c;">
                                        Rp {{ number_format($item->cost_price, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Card Footer Actions --}}
                        <div class="mt-4 pt-3 flex items-center justify-between gap-2 text-xs"
                            style="border-top:1px solid #efe4d6;">
                            <a href="{{ route('items.show', $item) }}"
                                class="inline-flex items-center gap-1 font-bold whitespace-nowrap hover:underline"
                                style="color:#3e231c; text-decoration:none;">
                                Detail &rarr;
                            </a>

                            @if($isAdminGudang)
                                <div class="flex items-center gap-3 shrink-0">
                                    <a href="{{ route('items.edit', $item) }}"
                                        class="font-semibold hover:underline whitespace-nowrap"
                                        style="color:#633b30; text-decoration:none;">
                                        Edit
                                    </a>
                                    <form action="{{ route('items.destroy', $item) }}" method="POST"
                                        onsubmit="return confirm('Hapus bahan baku {{ addslashes($item->name) }} dari sistem?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="font-semibold cursor-pointer hover:underline whitespace-nowrap"
                                            style="color:#be123c; background:none; border:none; padding:0;">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($items->hasPages())
            <div class="mt-4 p-4" style="background:#ffffff; border:1px solid #d9c4ab; border-radius:16px;">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    {{-- MODE 2: TAMPILAN DAFTAR (TABEL - TIDAK TERPOTONG) --}}
    <div id="catalogListView" class="hidden" style="background:#ffffff; border:1px solid #d9c4ab; border-radius:16px; overflow:hidden; box-shadow:0 4px 18px rgba(62,35,28,0.05);">
        <div class="overflow-x-auto">
            <table id="itemsCatalogTable" class="w-full text-left text-xs" style="min-width:860px;">
                <thead>
                    <tr class="border-b font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4">Bahan Baku</th>
                        <th class="py-3.5 px-4">Kategori</th>
                        <th class="py-3.5 px-4">Lokasi Penyimpanan</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Stok Saat Ini</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Batas Min</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Status</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap">Harga Beli</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($items as $item)
                        @php
                            $isOut = $item->current_stock <= 0;
                            $isLow = $item->current_stock <= $item->minimum_stock && !$isOut;
                            $fmtCurrentStock = (float)$item->current_stock == (int)$item->current_stock
                                ? number_format($item->current_stock, 0, ',', '.')
                                : rtrim(rtrim(number_format($item->current_stock, 2, ',', '.'), '0'), ',');
                            $fmtMinStock = (float)$item->minimum_stock == (int)$item->minimum_stock
                                ? number_format($item->minimum_stock, 0, ',', '.')
                                : rtrim(rtrim(number_format($item->minimum_stock, 2, ',', '.'), '0'), ',');

                            $itemLocation = $selectedLocation !== 'all' ? $selectedLocation : ($item->location ?? 'Gudang Utama (Pusat)');
                            $isMainWarehouse = str_contains($itemLocation, 'Utama');
                        @endphp
                        <tr class="transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-sm" style="color:#3e231c;">{{ $item->name }}</div>
                                <div class="text-[11px] font-mono mt-0.5" style="color:#7d5245;">
                                    Satuan: <strong class="font-sans" style="color:#3e231c;">{{ $item->unit }}</strong>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap"
                                    style="background:#f5ebe0; color:#3e231c; border:1px solid #d9c4ab; border-radius:8px;">
                                    {{ $item->category->name }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap"
                                    style="{{ $isMainWarehouse ? 'background:#fef3c7; color:#7c4a15; border:1px solid #fde68a;' : 'background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0;' }} border-radius:8px;">
                                    <span>{{ $isMainWarehouse ? '🏢' : '☕' }}</span>
                                    <span>{{ $itemLocation }}</span>
                                </span>
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="font-mono font-bold text-sm" style="color:#3e231c;">{{ $fmtCurrentStock }}</div>
                                <div class="text-[10px]" style="color:#7d5245;">{{ $item->unit }}</div>
                            </td>

                            <td class="py-3.5 px-4 text-center font-mono whitespace-nowrap" style="color:#633b30;">
                                {{ $fmtMinStock }} {{ $item->unit }}
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($isOut)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[10px] font-bold"
                                        style="background:#fff1f2; color:#be123c; border:1px solid #fecdd3; border-radius:9999px;">
                                        <span style="width:6px; height:6px; border-radius:9999px; background:#e11d48; display:inline-block;"></span>
                                        Habis
                                    </span>
                                @elseif($isLow)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[10px] font-bold"
                                        style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; border-radius:9999px;">
                                        <span style="width:6px; height:6px; border-radius:9999px; background:#d97706; display:inline-block;"></span>
                                        Menipis
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[10px] font-bold"
                                        style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; border-radius:9999px;">
                                        <span style="width:6px; height:6px; border-radius:9999px; background:#10b981; display:inline-block;"></span>
                                        Aman
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-right font-semibold whitespace-nowrap" style="color:#3e231c;">
                                Rp {{ number_format($item->cost_price, 0, ',', '.') }}
                                <div class="text-[10px] font-normal" style="color:#7d5245;">per {{ $item->unit }}</div>
                            </td>

                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('items.show', $item) }}"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-all"
                                        style="background:#f5ebe0; color:#3e231c; border:1px solid #c4ac91; text-decoration:none;"
                                        title="Lihat Kartu Stok">
                                        Kartu Stok
                                    </a>

                                    @if($isAdminGudang)
                                        <a href="{{ route('items.edit', $item) }}"
                                            class="inline-flex items-center justify-center p-1.5 rounded-lg transition-all"
                                            style="background:#fdfbf9; color:#633b30; border:1px solid #d9c4ab;"
                                            title="Edit Bahan">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                            </svg>
                                        </a>

                                        <form action="{{ route('items.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus bahan baku {{ addslashes($item->name) }} dari sistem?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center justify-center p-1.5 rounded-lg cursor-pointer transition-all"
                                                style="background:#fff1f2; color:#be123c; border:1px solid #fecdd3;" title="Hapus Bahan">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center" style="color:#7d5245;">
                                Tidak ada bahan baku yang sesuai dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="p-4 border-t" style="border-color:#d9c4ab;">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     MODAL KONVERTER EXCEL KE TABEL & IMPOR BAHAN BAKU
     ═══════════════════════════════════════════════════════════════ --}}
<div id="excelImportModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden items-center justify-center p-3 sm:p-5" style="display:none;">
    <div class="bg-zinc-900 border border-zinc-700/80 rounded-2xl w-full max-w-5xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden" onclick="event.stopPropagation()">
        
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-zinc-800 flex items-center justify-between bg-zinc-900/90">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white flex items-center gap-2">
                        Konverter Excel ke Tabel & Impor Bahan Baku
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">Realtime Converter</span>
                    </h3>
                    <p class="text-[11px] text-zinc-400">File Excel (.xlsx, .xls) atau .csv langsung dikonversi ke tabel interaktif sebelum disimpan ke database.</p>
                </div>
            </div>
            <button type="button" onclick="closeExcelImportModal()" class="w-8 h-8 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-400 hover:text-white flex items-center justify-center transition-all">
                &times;
            </button>
        </div>

        <!-- Modal Body (Scrollable) -->
        <div class="p-6 overflow-y-auto space-y-5 flex-1">

            <!-- STEP 1: DROPZONE FILE EXCEL -->
            <div id="dropzoneSection" class="space-y-4">
                <div id="dropArea"
                    class="border-2 border-dashed border-zinc-700 hover:border-amber-500/70 rounded-2xl p-8 text-center bg-zinc-950/50 hover:bg-zinc-950/80 transition-all cursor-pointer group">
                    <input type="file" id="excelFileInput" accept=".xlsx, .xls, .csv" class="hidden" onchange="onFileSelected(this.files)">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-zinc-850 group-hover:bg-amber-500/10 text-zinc-400 group-hover:text-amber-400 border border-zinc-700/60 group-hover:border-amber-500/30 flex items-center justify-center transition-all mb-3">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                    </div>
                    <div class="text-sm font-bold text-white mb-1">
                        Tarik & Lepas File Excel ke Sini, atau <span class="text-amber-400 underline decoration-amber-400/40 group-hover:decoration-amber-400">Pilih File</span>
                    </div>
                    <p class="text-xs text-zinc-400 mb-4">Mendukung format spreadsheet <strong>.xlsx, .xls, atau .csv</strong></p>
                    
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-zinc-850 border border-zinc-700/70 text-[11px] text-zinc-400">
                        <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Format kolom otomatis terdeteksi: <strong>Nama Bahan, Kategori, Satuan, Stok Awal, Stok Min, Harga Beli, Keterangan</strong>
                    </div>
                </div>

                <!-- Template Download Card -->
                <div class="p-3.5 rounded-xl bg-zinc-950 border border-zinc-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white">Belum Punya File Format Sesuai?</div>
                            <div class="text-[10px] text-zinc-400">Gunakan template resmi kami yang sudah terisi contoh bahan kopi & sirup.</div>
                        </div>
                    </div>
                    <button type="button" onclick="downloadExcelTemplate()"
                        class="px-3 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-emerald-400 border border-emerald-500/20 text-xs font-semibold flex items-center justify-center gap-1.5 transition-all shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Unduh Template Excel
                    </button>
                </div>
            </div>

            <!-- STEP 2: CONVERTED LIVE TABLE PREVIEW (Shown after parsing) -->
            <div id="previewSection" class="space-y-4" style="display:none;">
                <!-- Baris Info File & Filter -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-zinc-950 border border-zinc-800">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <div>
                            <div class="text-xs font-bold text-white flex items-center gap-2">
                                <span id="parsedFileName">data.xlsx</span>
                                <span id="parsedRowCountBadge" class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-400 text-[10px] font-mono border border-emerald-500/20">0 baris</span>
                            </div>
                            <div class="text-[10px] text-zinc-400">File berhasil dikonversi ke tabel. Anda dapat meneliti atau menghapus baris sebelum disimpan.</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" id="previewSearchInput" oninput="filterPreviewTable(this.value)" placeholder="Saring baris hasil konversi..."
                            class="bg-zinc-900 border border-zinc-700/80 rounded-lg px-3 py-1.5 text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-amber-500 w-48 sm:w-60">
                        <button type="button" onclick="resetExcelDropzone()" class="px-2.5 py-1.5 rounded-lg bg-zinc-850 hover:bg-zinc-800 text-zinc-400 hover:text-white border border-zinc-700 text-xs transition-all" title="Ganti File">
                            Ganti File
                        </button>
                    </div>
                </div>

                <!-- Live Converted Table -->
                <div class="border border-zinc-800 rounded-xl overflow-hidden bg-zinc-950/60 max-h-[50vh] overflow-y-auto">
                    <table class="w-full text-left text-xs" id="convertedPreviewTable">
                        <thead class="sticky top-0 bg-zinc-900 border-b border-zinc-800 z-10 text-[10px] uppercase font-semibold text-zinc-400">
                            <tr>
                                <th class="py-2.5 px-3 w-10 text-center">#</th>
                                <th class="py-2.5 px-3">Nama Bahan</th>
                                <th class="py-2.5 px-3">Kategori</th>
                                <th class="py-2.5 px-3 text-center">Satuan</th>
                                <th class="py-2.5 px-3 text-center">Stok Awal</th>
                                <th class="py-2.5 px-3 text-center">Stok Min</th>
                                <th class="py-2.5 px-3 text-right">Harga Beli</th>
                                <th class="py-2.5 px-3">Keterangan</th>
                                <th class="py-2.5 px-3 text-center w-12">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="convertedPreviewBody" class="divide-y divide-zinc-800/60 text-zinc-300">
                            <!-- Rows injected via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-4 border-t border-zinc-800 bg-zinc-900/90 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-[11px] text-zinc-400">
                <span id="footerInfoText">Pilih atau letakkan file Excel untuk memulai konversi.</span>
            </div>
            <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                <button type="button" onclick="closeExcelImportModal()"
                    class="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-semibold transition-all">
                    Tutup
                </button>
                <button type="button" id="btnConfirmImport" onclick="submitConvertedData()" disabled
                    class="px-5 py-2 rounded-xl bg-zinc-700 text-zinc-500 font-bold text-xs flex items-center gap-2 cursor-not-allowed transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan ke Katalog Bahan</span>
                </button>
            </div>
        </div>

    </div>
</div>

<script>
    let parsedItems = [];

    function openExcelImportModal() {
        const m = document.getElementById('excelImportModal');
        m.style.display = 'flex';
        m.classList.remove('hidden');
    }

    function closeExcelImportModal() {
        const m = document.getElementById('excelImportModal');
        m.style.display = 'none';
        m.classList.add('hidden');
    }

    // Drag and drop event listeners
    const dropArea = document.getElementById('dropArea');
    if (dropArea) {
        ['dragenter', 'dragover'].forEach(name => {
            dropArea.addEventListener(name, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropArea.classList.add('border-amber-500', 'bg-zinc-900/90');
            });
        });
        ['dragleave', 'drop'].forEach(name => {
            dropArea.addEventListener(name, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropArea.classList.remove('border-amber-500', 'bg-zinc-900/90');
            });
        });
        dropArea.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files && files.length > 0) {
                onFileSelected(files);
            }
        });
        dropArea.addEventListener('click', () => {
            document.getElementById('excelFileInput').click();
        });
    }

    function onFileSelected(files) {
        if (!files || files.length === 0) return;
        const file = files[0];
        document.getElementById('parsedFileName').textContent = file.name;

        const reader = new FileReader();
        const isCsv = file.name.endsWith('.csv') || file.name.endsWith('.txt');

        if (window.XLSX && !isCsv) {
            reader.onload = function(e) {
                try {
                    const data = new Uint8Array(e.target.result);
                    const workbook = XLSX.read(data, { type: 'array' });
                    const firstSheetName = workbook.SheetNames[0];
                    const worksheet = workbook.Sheets[firstSheetName];
                    const jsonRows = XLSX.utils.sheet_to_json(worksheet, { header: 1 });
                    processExcelRows(jsonRows);
                } catch (err) {
                    console.error('Error parsing XLSX:', err);
                    alert('Gagal membaca file Excel. Pastikan format file tidak rusak.');
                }
            };
            reader.readAsArrayBuffer(file);
        } else {
            // Text / CSV Fallback Parser
            reader.onload = function(e) {
                try {
                    const text = e.target.result;
                    const lines = text.split(/\r?\n/).filter(line => line.trim().length > 0);
                    const rows = lines.map(line => {
                        // Regex to split by comma while honoring quotes
                        const matches = line.match(/(".*?"|[^",\s]+)(?=\s*,|\s*$)/g);
                        if (!matches) {
                            return line.split(',').map(c => c.trim().replace(/^"|"$/g, ''));
                        }
                        return matches.map(c => c.trim().replace(/^"|"$/g, ''));
                    });
                    processExcelRows(rows);
                } catch (err) {
                    console.error('Error parsing CSV:', err);
                    alert('Gagal memproses file CSV.');
                }
            };
            reader.readAsText(file);
        }
    }

    function processExcelRows(rawRows) {
        if (!rawRows || rawRows.length < 2) {
            alert('File Excel kosong atau tidak memiliki baris data yang cukup.');
            return;
        }

        const headers = rawRows[0].map(h => String(h || '').trim().toLowerCase());
        const headerMap = {
            name: -1,
            category: -1,
            unit: -1,
            current_stock: -1,
            minimum_stock: -1,
            cost_price: -1,
            description: -1
        };

        headers.forEach((h, idx) => {
            if (h.includes('nama') || h.includes('item') || h.includes('barang') || h.includes('produk')) headerMap.name = idx;
            else if (h.includes('kategori') || h.includes('category')) headerMap.category = idx;
            else if (h.includes('satuan') || h.includes('unit') || h.includes('uom')) headerMap.unit = idx;
            else if (h.includes('stok awal') || h.includes('awal') || h.includes('saldo') || (h.includes('stok') && !h.includes('min'))) headerMap.current_stock = idx;
            else if (h.includes('min') || h.includes('batas')) headerMap.minimum_stock = idx;
            else if (h.includes('harga') || h.includes('beli') || h.includes('cost') || h.includes('price')) headerMap.cost_price = idx;
            else if (h.includes('ket') || h.includes('deskripsi') || h.includes('note')) headerMap.description = idx;
        });

        // Fallback default index positions if headers didn't match
        if (headerMap.name === -1) headerMap.name = 0;
        if (headerMap.category === -1) headerMap.category = 1;
        if (headerMap.unit === -1) headerMap.unit = 2;
        if (headerMap.current_stock === -1) headerMap.current_stock = 3;
        if (headerMap.minimum_stock === -1) headerMap.minimum_stock = 4;
        if (headerMap.cost_price === -1) headerMap.cost_price = 5;
        if (headerMap.description === -1) headerMap.description = 6;

        parsedItems = [];
        for (let i = 1; i < rawRows.length; i++) {
            const row = rawRows[i];
            if (!row || row.length === 0) continue;

            const name = String(row[headerMap.name] || '').trim();
            if (!name) continue;

            const category = String(row[headerMap.category] || 'Umum').trim() || 'Umum';
            const unit = String(row[headerMap.unit] || 'pcs').trim() || 'pcs';
            const curStock = parseFloat(String(row[headerMap.current_stock] || '0').replace(/[^0-9.-]/g, '')) || 0;
            const minStock = parseFloat(String(row[headerMap.minimum_stock] || '5').replace(/[^0-9.-]/g, '')) || 5;
            const cost = parseFloat(String(row[headerMap.cost_price] || '0').replace(/[^0-9.-]/g, '')) || 0;
            const desc = String(row[headerMap.description] || '').trim();

            parsedItems.push({
                name: name,
                category: category,
                unit: unit,
                current_stock: curStock,
                minimum_stock: minStock,
                cost_price: cost,
                description: desc
            });
        }

        if (parsedItems.length === 0) {
            alert('Tidak ditemukan baris bahan baku yang valid dalam file Excel tersebut.');
            return;
        }

        // Show Preview Section
        document.getElementById('dropzoneSection').style.display = 'none';
        document.getElementById('previewSection').style.display = 'block';
        document.getElementById('parsedRowCountBadge').textContent = `${parsedItems.length} baris terkonversi`;
        document.getElementById('footerInfoText').textContent = `${parsedItems.length} bahan baku berhasil dikonversi dan siap dimasukkan ke katalog.`;

        // Enable Submit Button
        const btn = document.getElementById('btnConfirmImport');
        btn.disabled = false;
        btn.className = "px-5 py-2 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-zinc-950 font-bold text-xs flex items-center gap-2 shadow-lg shadow-amber-950/40 transition-all cursor-pointer";

        renderPreviewTable(parsedItems);
    }

    function renderPreviewTable(rows) {
        const tbody = document.getElementById('convertedPreviewBody');
        tbody.innerHTML = '';

        rows.forEach((item, idx) => {
            const tr = document.createElement('tr');
            tr.className = "hover:bg-zinc-850/50 transition-colors";
            tr.innerHTML = `
                <td class="py-2.5 px-3 text-center text-zinc-500 font-mono text-[11px]">${idx + 1}</td>
                <td class="py-2.5 px-3 font-semibold text-white">${escapeHtml(item.name)}</td>
                <td class="py-2.5 px-3">
                    <span class="px-2 py-0.5 rounded-md bg-zinc-800 text-zinc-300 border border-zinc-700/60 text-[10px] font-medium">
                        ${escapeHtml(item.category)}
                    </span>
                </td>
                <td class="py-2.5 px-3 text-center text-zinc-300 font-mono">${escapeHtml(item.unit)}</td>
                <td class="py-2.5 px-3 text-center font-mono text-emerald-400 font-semibold">${item.current_stock.toLocaleString('id-ID')}</td>
                <td class="py-2.5 px-3 text-center font-mono text-zinc-400">${item.minimum_stock.toLocaleString('id-ID')}</td>
                <td class="py-2.5 px-3 text-right font-mono font-medium text-amber-300">Rp ${item.cost_price.toLocaleString('id-ID')}</td>
                <td class="py-2.5 px-3 text-zinc-400 text-[11px] truncate max-w-[150px]" title="${escapeHtml(item.description)}">${escapeHtml(item.description || '-')}</td>
                <td class="py-2.5 px-3 text-center">
                    <button type="button" onclick="removePreviewRow(${idx})" class="p-1 rounded text-zinc-500 hover:text-rose-400 hover:bg-rose-500/10 transition-colors" title="Hapus baris ini">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    function removePreviewRow(index) {
        parsedItems.splice(index, 1);
        document.getElementById('parsedRowCountBadge').textContent = `${parsedItems.length} baris`;
        document.getElementById('footerInfoText').textContent = `${parsedItems.length} bahan baku siap dimasukkan.`;
        if (parsedItems.length === 0) {
            resetExcelDropzone();
        } else {
            renderPreviewTable(parsedItems);
        }
    }

    function filterPreviewTable(query) {
        const q = (query || '').toLowerCase().trim();
        if (!q) {
            renderPreviewTable(parsedItems);
            return;
        }
        const filtered = parsedItems.filter(item => 
            item.name.toLowerCase().includes(q) ||
            item.category.toLowerCase().includes(q) ||
            item.unit.toLowerCase().includes(q) ||
            item.description.toLowerCase().includes(q)
        );
        renderPreviewTable(filtered);
    }

    function resetExcelDropzone() {
        parsedItems = [];
        document.getElementById('excelFileInput').value = '';
        document.getElementById('dropzoneSection').style.display = 'block';
        document.getElementById('previewSection').style.display = 'none';
        document.getElementById('footerInfoText').textContent = 'Pilih atau letakkan file Excel untuk memulai konversi.';
        const btn = document.getElementById('btnConfirmImport');
        btn.disabled = true;
        btn.className = "px-5 py-2 rounded-xl bg-zinc-700 text-zinc-500 font-bold text-xs flex items-center gap-2 cursor-not-allowed transition-all";
    }

    function submitConvertedData() {
        if (!parsedItems || parsedItems.length === 0) {
            alert('Tidak ada data bahan untuk disimpan.');
            return;
        }

        const btn = document.getElementById('btnConfirmImport');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-zinc-950 inline" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Menyimpan ${parsedItems.length} Data...`;

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        fetch("{{ route('items.import') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                "Accept": "application/json"
            },
            body: JSON.stringify({ items: parsedItems })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message || 'Data Excel berhasil dikonversi dan disimpan ke katalog!');
                window.location.reload();
            } else {
                alert(data.message || 'Terjadi kesalahan saat menyimpan data.');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        })
        .catch(err => {
            console.error('Import error:', err);
            alert('Gagal menghubungi server. Silakan coba lagi.');
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }

    // Unduh Template Excel Resmi
    function downloadExcelTemplate() {
        const templateData = [
            ["Nama Bahan Baku", "Kategori", "Satuan", "Stok Awal", "Stok Minimal", "Harga Beli (Rp)", "Keterangan"],
            ["Espresso House Blend", "Coffee Beans", "kg", 15, 5, 120000, "Blend Arabica 70% Robusta 30%"],
            ["Single Origin Aceh Gayo", "Coffee Beans", "kg", 8, 3, 145000, "Medium roast untuk Manual Brew"],
            ["Fresh Milk Diamond", "Dairy", "liter", 30, 10, 18500, "Susu segar pasteurisasi dingin"],
            ["Sirup Vanilla Monin", "Syrup & Flavor", "botol", 6, 2, 135000, "Botol kaca 700ml"],
            ["Sirup Caramel Monin", "Syrup & Flavor", "botol", 5, 2, 135000, "Botol kaca 700ml"],
            ["Paper Cup Hot 8oz", "Packaging", "pcs", 500, 100, 450, "Cangkir kertas takeaway kopi panas"],
            ["Cup Injection PP 16oz", "Packaging", "pcs", 1000, 200, 650, "Gelas plastik ice coffee tebal"]
        ];

        if (window.XLSX) {
            const ws = XLSX.utils.aoa_to_sheet(templateData);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "BahanBaku");
            XLSX.writeFile(wb, "template_impor_bahan_baku_halfkopi.xlsx");
        } else {
            // CSV Fallback
            let csvContent = "data:text/csv;charset=utf-8," + templateData.map(e => e.map(val => `"${val}"`).join(",")).join("\n");
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "template_impor_bahan_baku_halfkopi.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }

    // Toggle Tampilan Kartu vs Daftar (Disimpan di localStorage)
    function setCatalogView(mode) {
        const cardView = document.getElementById('catalogCardView');
        const listView = document.getElementById('catalogListView');
        const btnCard = document.getElementById('btnViewCard');
        const btnList = document.getElementById('btnViewList');
        if (!cardView || !listView || !btnCard || !btnList) return;

        const isList = mode === 'list';
        cardView.classList.toggle('hidden', isList);
        listView.classList.toggle('hidden', !isList);

        btnCard.style.background = isList ? 'transparent' : '#3e231c';
        btnCard.style.color = isList ? '#633b30' : '#ffffff';
        btnList.style.background = isList ? '#3e231c' : 'transparent';
        btnList.style.color = isList ? '#ffffff' : '#633b30';

        try { localStorage.setItem('halfkopi_items_view', isList ? 'list' : 'card'); } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', function () {
        let savedMode = 'card';
        try { savedMode = localStorage.getItem('halfkopi_items_view') || 'card'; } catch (e) {}
        setCatalogView(savedMode);
    });

    // Ekspor Seluruh Tabel Saat Ini ke Excel
    function exportCurrentTableToExcel() {
        const table = document.getElementById('itemsCatalogTable') || document.querySelector('table');
        if (!table) return;

        if (window.XLSX) {
            const wb = XLSX.utils.table_to_book(table, { sheet: "KatalogBahan" });
            const todayStr = new Date().toISOString().slice(0, 10);
            XLSX.writeFile(wb, `katalog_bahan_baku_halfkopi_${todayStr}.xlsx`);
        } else {
            alert('Library Excel sedang dimuat, silakan coba beberapa saat lagi.');
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>
@endsection
