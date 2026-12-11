@extends('layouts.app')

@php
    $currUser = auth()->user();
    $isAdminGudang = $currUser->isAdmin();
    $userAssignedLoc = $currUser->location ?? ($isAdminGudang ? \App\Models\User::MAIN_WAREHOUSE : 'Outlet Cibeber');
    $outlets = \App\Models\User::OUTLETS;
    $allLocations = \App\Models\User::LOCATIONS;
    $requestedMode = old('transaction_mode', request('mode') === 'distribution' ? 'distribution' : 'outlet_out');
    $initialMode = ($isAdminGudang && $requestedMode === 'distribution') ? 'distribution' : 'outlet_out';
@endphp

@section('title', $initialMode === 'distribution' ? 'Distribusi Gudang ke Outlet' : 'Catat Pengeluaran Bahan')
@section('page-title', $initialMode === 'distribution' ? 'Distribusi Gudang ke Outlet' : 'Form Stok Keluar per Outlet')
@section('page-subtitle', 'Pencatatan distribusi stok dari Gudang Utama ke Outlet atau pemakaian bahan operasional outlet')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    {{-- Server-side Validation Errors --}}
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-950/60 border border-rose-500/40 text-xs text-rose-200 space-y-1">
            <div class="font-bold text-rose-300 flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Gagal menyimpan transaksi:
            </div>
            <ul class="list-disc list-inside space-y-0.5 pl-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Mode Switcher (Admin Gudang / Admin Utama) vs Locked Outlet Banner --}}
    @if($isAdminGudang)
        <div class="bg-zinc-900/80 border border-zinc-800 rounded-2xl p-2 flex flex-col sm:flex-row gap-2">
            <button type="button" id="tabOutletOut" onclick="switchTransactionMode('outlet_out')"
                class="flex-1 px-4 py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                Stok Keluar per Outlet / Operasional
            </button>
            <button type="button" id="tabDistribution" onclick="switchTransactionMode('distribution')"
                class="flex-1 px-4 py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                Distribusi Gudang Utama ke Outlet
            </button>
        </div>
    @else
        <div class="p-4 rounded-xl bg-emerald-950/25 border border-emerald-500/30 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs text-zinc-200">
                <span class="text-base">📍</span>
                <div>
                    <span class="font-bold text-white">Lokasi Outlet Aktif: {{ $userAssignedLoc }}</span>
                    <div class="text-[11px] text-zinc-400">Form ini hanya menampilkan dan memotong stok bahan milik outlet Anda.</div>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shrink-0">
                Terkunci
            </span>
        </div>
    @endif

    <!-- Helper Guidance -->
    <div id="modeGuidanceBox" class="p-4 rounded-xl bg-amber-950/20 border border-amber-500/20 flex items-start gap-3">
        <div class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="text-xs text-zinc-300" id="modeGuidanceText">
            <span class="font-bold text-white">Petunjuk Pengeluaran Bahan:</span> Pilih tujuan pemakaian (Station Bar Espresso, Kitchen Makanan, atau Waste/Spillage). Sistem akan memvalidasi otomatis agar jumlah yang dikeluarkan tidak melebihi sisa stok lokasi terpilih.
        </div>
    </div>

    <form action="{{ route('stock-out.store') }}" method="POST" id="stockOutForm" class="space-y-6">
        @csrf
        <input type="hidden" name="transaction_mode" id="transactionModeInput" value="{{ $initialMode }}">

        <!-- Informasi Utama -->
        <div class="bg-zinc-900/80 border border-zinc-800 rounded-2xl p-6">
            <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center text-xs">1</span>
                <span id="section1Title">Informasi Pengeluaran & Lokasi</span>
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label for="date" class="block text-xs font-semibold text-zinc-300 mb-1.5">Tanggal Transaksi <span class="text-rose-400">*</span></label>
                    <input type="date" name="date" id="date" value="{{ old('date', $today) }}" required
                        class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                </div>

                {{-- Outlet / Lokasi Asal (Mode: Stok Keluar per Outlet) --}}
                <div id="sourceLocationWrapper">
                    <label for="source_location" class="block text-xs font-semibold text-zinc-300 mb-1.5">Lokasi / Outlet Asal Stok <span class="text-rose-400">*</span></label>
                    @if($isAdminGudang)
                        <select name="source_location" id="source_location" onchange="onLocationFilterChange()"
                            class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                            @foreach($allLocations as $locName)
                                <option value="{{ $locName }}" {{ old('source_location', \App\Models\User::MAIN_WAREHOUSE) === $locName ? 'selected' : '' }}>
                                    {{ $locName === \App\Models\User::MAIN_WAREHOUSE ? '🏢 ' : '☕ ' }}{{ $locName }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="hidden" name="source_location" id="source_location" value="{{ $userAssignedLoc }}">
                        <div class="w-full bg-zinc-950/70 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-emerald-300 font-semibold">
                            ☕ {{ $userAssignedLoc }}
                        </div>
                    @endif
                </div>

                {{-- Outlet Tujuan (Mode: Distribusi Gudang ke Outlet) --}}
                <div id="distributionTargetWrapper" class="hidden">
                    <label for="target_outlet" class="block text-xs font-semibold text-zinc-300 mb-1.5">Outlet Tujuan Distribusi <span class="text-rose-400">*</span></label>
                    <select name="target_outlet" id="target_outlet" onchange="syncDistributionDestination()"
                        class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                        <option value="">-- Pilih Outlet Tujuan --</option>
                        @foreach($outlets as $outletName)
                            <option value="{{ $outletName }}" {{ old('target_outlet') === $outletName ? 'selected' : '' }}>
                                ☕ {{ $outletName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tujuan Pemakaian (Mode: Stok Keluar per Outlet) --}}
                <div id="destinationSelectWrapper">
                    <label for="destination_or_reason_select" class="block text-xs font-semibold text-zinc-300 mb-1.5">Tujuan Pemakaian / Alasan <span class="text-rose-400">*</span></label>
                    <select id="destination_or_reason_select" onchange="syncOutletDestination()"
                        class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                        @foreach($destinations as $val => $label)
                            <option value="{{ $val }}" {{ old('destination_or_reason') == $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Sumber Gudang Utama indicator (Mode: Distribusi) --}}
                <div id="distributionSourceBadgeWrapper" class="hidden">
                    <label class="block text-xs font-semibold text-zinc-300 mb-1.5">Gudang Asal Pengiriman</label>
                    <div class="w-full bg-zinc-950/70 border border-amber-500/30 rounded-xl px-3 py-2 text-xs text-amber-300 font-semibold flex items-center justify-between">
                        <span>🏢 {{ \App\Models\User::MAIN_WAREHOUSE }}</span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-400">Pusat</span>
                    </div>
                </div>

                {{-- Actual submitted field for destination_or_reason --}}
                <input type="hidden" name="destination_or_reason" id="destination_or_reason" value="{{ old('destination_or_reason', array_key_first($destinations)) }}">

                <div>
                    <label for="reference_number" class="block text-xs font-semibold text-zinc-300 mb-1.5" id="referenceLabel">No Requisisi / Shift / Bon</label>
                    <input type="text" name="reference_number" id="reference_number" value="{{ old('reference_number') }}" placeholder="Cth: REQ-BAR-PAGI-01"
                        class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-amber-500">
                </div>

                <div class="sm:col-span-2">
                    <label for="notes" class="block text-xs font-semibold text-zinc-300 mb-1.5">Keterangan Tambahan</label>
                    <input type="text" name="notes" id="notes" value="{{ old('notes') }}" placeholder="Cth: Permintaan restock chiller bawah bar, atau keterangan pengiriman..."
                        class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-amber-500">
                </div>
            </div>
        </div>

        <!-- Daftar Barang Keluar (Multi Items) -->
        <div class="bg-zinc-900/80 border border-zinc-800 rounded-2xl p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center text-xs">2</span>
                        <span id="section2Title">Daftar Bahan Yang Dikeluarkan</span>
                    </h3>
                    <p class="text-[11px] text-zinc-400 mt-1" id="activeLocationSummary"></p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Tombol Konversi Excel Pengeluaran -->
                    <input type="file" id="stockOutExcelInput" accept=".xlsx, .xls, .csv" class="hidden" onchange="handleStockOutExcel(this.files)">
                    <button type="button" onclick="document.getElementById('stockOutExcelInput').click()"
                        class="px-3 py-1.5 rounded-lg bg-zinc-850 hover:bg-zinc-800 text-amber-300 border border-amber-500/30 hover:border-amber-500/60 text-xs font-semibold flex items-center gap-1.5 transition-all shadow-sm"
                        title="Unggah file Excel daftar pemakaian/distribusi untuk otomatis mengisi tabel">
                        <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Konversi dari Excel
                    </button>

                    <!-- Tombol Tambah Baris Manual -->
                    <button type="button" onclick="addRow()"
                        class="px-3 py-1.5 rounded-lg bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 border border-amber-500/20 text-xs font-bold flex items-center gap-1.5 transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        Tambah Baris
                    </button>
                </div>
            </div>

            <!-- Banner Notifikasi Konversi Excel -->
            <div id="excelConvertNoticeOut" style="display:none;" class="mb-4 p-3 rounded-xl bg-amber-950/40 border border-amber-500/30 flex items-center justify-between text-xs text-amber-300">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span id="excelConvertMessageOut">Berhasil mengonversi baris Excel ke dalam tabel!</span>
                </div>
                <button type="button" onclick="this.parentElement.style.display='none'" class="text-amber-400 hover:text-amber-200 text-base font-bold">&times;</button>
            </div>

            <!-- Empty Location Items Notice -->
            <div id="emptyLocationNotice" class="hidden mb-4 p-4 rounded-xl bg-zinc-950 border border-zinc-800 text-xs text-zinc-400 text-center">
                Belum ada bahan baku dengan stok &gt; 0 di lokasi ini.
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" id="itemsTable">
                    <thead>
                        <tr class="border-b border-zinc-800 text-zinc-400 font-semibold uppercase tracking-wider text-[10px]">
                            <th class="pb-3 w-5/12">Bahan Baku & Stok Tersedia</th>
                            <th class="pb-3 w-2/12">Jumlah (Qty)</th>
                            <th class="pb-3 w-4/12">Catatan Per Item (Opsional)</th>
                            <th class="pb-3 text-center w-12">Hapus</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody" class="divide-y divide-zinc-800/60">
                        <tr class="item-row">
                            <td class="py-3 pr-2 align-top">
                                <select name="items[0][item_id]" onchange="onItemChange(this)" required
                                    class="item-select w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                                    <option value="">-- Pilih Bahan Baku --</option>
                                </select>
                                <div class="item-stock-warning text-[11px] text-zinc-400 font-medium mt-1"></div>
                            </td>
                            <td class="py-3 px-2 align-top">
                                <div class="flex items-center gap-1">
                                    <input type="number" step="0.01" min="0.01" name="items[0][quantity]" value="1" oninput="validateAllStocks()" required
                                        class="item-qty w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                                    <span class="item-unit text-[10px] text-zinc-400 font-medium shrink-0">unit</span>
                                </div>
                            </td>
                            <td class="py-3 px-2 align-top">
                                <input type="text" name="items[0][notes]" placeholder="Catatan station / pengiriman..."
                                    class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                            </td>
                            <td class="py-3 pl-2 text-center align-top pt-4">
                                <button type="button" onclick="removeRow(this)" class="p-1 text-zinc-600 hover:text-rose-400 transition-colors" title="Hapus baris">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Live Summary & Stock Validation Status --}}
            <div class="mt-4 pt-4 border-t border-zinc-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <div class="text-zinc-400">
                    Total Jenis Baris: <strong class="text-white" id="summaryRowCount">1</strong> &bull;
                    Estimasi Nilai: <strong class="text-amber-400" id="summaryTotalCost">Rp 0</strong>
                </div>
                <div id="stockStatusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-zinc-800 text-zinc-300">
                    Pilih bahan baku untuk validasi stok
                </div>
            </div>
        </div>

        {{-- Banner Validasi Stok Tidak Cukup --}}
        <div id="stockValidationBanner" class="hidden p-4 rounded-xl bg-rose-950/60 border border-rose-500/40 text-xs text-rose-200 space-y-1.5">
            <div class="font-bold text-rose-300 flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Validasi Stok Tidak Cukup — Transaksi belum dapat disimpan:
            </div>
            <ul id="stockValidationList" class="list-disc list-inside space-y-0.5 pl-1 text-rose-200"></ul>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('stock-out.index') }}" class="px-5 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-semibold transition-all">
                Batal
            </a>
            <button type="submit" id="submitBtn"
                class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 disabled:opacity-45 disabled:cursor-not-allowed text-zinc-950 text-xs font-bold shadow-lg shadow-amber-950/40 transition-all transform active:scale-95">
                <span id="submitBtnText">Konfirmasi Simpan Pengeluaran</span>
            </button>
        </div>
    </form>
</div>

<script>
    const MAIN_WAREHOUSE = @json(\App\Models\User::MAIN_WAREHOUSE);
    const IS_ADMIN = @json($isAdminGudang);
    const USER_ASSIGNED_LOCATION = @json($userAssignedLoc);
    const itemsData = @json($items);

    let currentMode = @json($initialMode);
    let rowIndex = 1;

    function formatStockNumber(val) {
        const num = parseFloat(val) || 0;
        return Number.isInteger(num)
            ? num.toLocaleString('id-ID')
            : num.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    }

    function getItemLocationName(item) {
        if (item.location_model && item.location_model.name) {
            return item.location_model.name;
        }
        return item.location || MAIN_WAREHOUSE;
    }

    function getActiveSourceLocation() {
        if (currentMode === 'distribution') {
            return MAIN_WAREHOUSE;
        }
        if (IS_ADMIN) {
            const locEl = document.getElementById('source_location');
            return locEl ? locEl.value : MAIN_WAREHOUSE;
        }
        return USER_ASSIGNED_LOCATION;
    }

    function getFilteredItems() {
        const activeLoc = getActiveSourceLocation();
        return itemsData.filter(it => getItemLocationName(it) === activeLoc);
    }

    function buildItemOptionsHtml(selectedId = '') {
        const filtered = getFilteredItems();
        let html = '<option value="">-- Pilih Bahan Baku --</option>';
        filtered.forEach(it => {
            const sel = String(it.id) === String(selectedId) ? 'selected' : '';
            html += `<option value="${it.id}" ${sel}>${it.name} - Tersedia: ${formatStockNumber(it.current_stock)} ${it.unit}</option>`;
        });
        return html;
    }

    function refreshAllRowDropdowns(preserveSelection = false) {
        const filtered = getFilteredItems();
        const emptyNotice = document.getElementById('emptyLocationNotice');
        const activeLoc = getActiveSourceLocation();

        document.getElementById('activeLocationSummary').textContent =
            `Menampilkan ${filtered.length} bahan baku tersedia di ${activeLoc}.`;

        if (filtered.length === 0) {
            emptyNotice.classList.remove('hidden');
        } else {
            emptyNotice.classList.add('hidden');
        }

        document.querySelectorAll('.item-row').forEach(row => {
            const select = row.querySelector('.item-select');
            const prevVal = preserveSelection ? select.value : '';
            const stillExists = prevVal && filtered.some(it => String(it.id) === String(prevVal));
            select.innerHTML = buildItemOptionsHtml(stillExists ? prevVal : '');
            onItemChange(select, true);
        });

        validateAllStocks();
    }

    function switchTransactionMode(mode) {
        if (!IS_ADMIN) return;
        currentMode = mode;
        document.getElementById('transactionModeInput').value = mode;

        const tabOut = document.getElementById('tabOutletOut');
        const tabDist = document.getElementById('tabDistribution');
        const sourceWrapper = document.getElementById('sourceLocationWrapper');
        const distTargetWrapper = document.getElementById('distributionTargetWrapper');
        const destSelectWrapper = document.getElementById('destinationSelectWrapper');
        const distSourceBadgeWrapper = document.getElementById('distributionSourceBadgeWrapper');
        const targetOutletEl = document.getElementById('target_outlet');

        if (mode === 'distribution') {
            tabDist.className = 'flex-1 px-4 py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition-all bg-amber-500 text-zinc-950 shadow-md shadow-amber-500/20';
            tabOut.className = 'flex-1 px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center justify-center gap-2 transition-all bg-zinc-950 hover:bg-zinc-800 text-zinc-300 border border-zinc-800';

            sourceWrapper.classList.add('hidden');
            destSelectWrapper.classList.add('hidden');
            distTargetWrapper.classList.remove('hidden');
            distSourceBadgeWrapper.classList.remove('hidden');
            targetOutletEl.required = true;

            document.getElementById('section1Title').textContent = 'Informasi Distribusi Gudang ke Outlet';
            document.getElementById('section2Title').textContent = 'Daftar Bahan Yang Didistribusikan';
            document.getElementById('referenceLabel').textContent = 'No Surat Jalan / DO Distribusi';
            document.getElementById('reference_number').placeholder = 'Cth: SJ-DIST-2026-001';
            document.getElementById('submitBtnText').textContent = 'Konfirmasi Kirim Distribusi';
            document.getElementById('modeGuidanceText').innerHTML =
                '<span class="font-bold text-white">Petunjuk Distribusi ke Outlet:</span> Pilih outlet tujuan dan bahan baku dari <strong>Gudang Utama (Pusat)</strong>. Sistem memvalidasi agar jumlah pengiriman tidak melebihi stok gudang pusat.';

            syncDistributionDestination();
        } else {
            tabOut.className = 'flex-1 px-4 py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition-all bg-amber-500 text-zinc-950 shadow-md shadow-amber-500/20';
            tabDist.className = 'flex-1 px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center justify-center gap-2 transition-all bg-zinc-950 hover:bg-zinc-800 text-zinc-300 border border-zinc-800';

            sourceWrapper.classList.remove('hidden');
            destSelectWrapper.classList.remove('hidden');
            distTargetWrapper.classList.add('hidden');
            distSourceBadgeWrapper.classList.add('hidden');
            targetOutletEl.required = false;

            document.getElementById('section1Title').textContent = 'Informasi Pengeluaran & Lokasi Outlet';
            document.getElementById('section2Title').textContent = 'Daftar Bahan Yang Dikeluarkan';
            document.getElementById('referenceLabel').textContent = 'No Requisisi / Shift / Bon';
            document.getElementById('reference_number').placeholder = 'Cth: REQ-BAR-PAGI-01';
            document.getElementById('submitBtnText').textContent = 'Konfirmasi Simpan Pengeluaran';
            document.getElementById('modeGuidanceText').innerHTML =
                '<span class="font-bold text-white">Petunjuk Stok Keluar per Outlet:</span> Pilih lokasi outlet/gudang dan tujuan pemakaian. Sistem memvalidasi otomatis agar jumlah yang dikeluarkan tidak melebihi sisa stok lokasi tersebut.';

            syncOutletDestination();
        }

        refreshAllRowDropdowns(false);
    }

    function syncDistributionDestination() {
        const target = document.getElementById('target_outlet').value;
        document.getElementById('destination_or_reason').value = target ? `Distribusi ke ${target}` : '';
    }

    function syncOutletDestination() {
        const sel = document.getElementById('destination_or_reason_select');
        if (sel) {
            document.getElementById('destination_or_reason').value = sel.value;
        }
    }

    function onLocationFilterChange() {
        refreshAllRowDropdowns(false);
    }

    function onItemChange(selectElem, skipFullValidate = false) {
        const row = selectElem.closest('.item-row');
        const selectedId = selectElem.value;
        const item = itemsData.find(i => String(i.id) === String(selectedId));
        const qtyInput = row.querySelector('.item-qty');
        const unitSpan = row.querySelector('.item-unit');

        if (item) {
            unitSpan.textContent = item.unit;
            qtyInput.max = item.current_stock;
        } else {
            unitSpan.textContent = 'unit';
            qtyInput.removeAttribute('max');
        }

        if (!skipFullValidate) {
            validateAllStocks();
        }
    }

    function validateAllStocks() {
        const rows = Array.from(document.querySelectorAll('.item-row'));
        const totalsByItem = {};
        const rowCountByItem = {};
        const errors = [];
        let totalCost = 0;
        let selectedRowCount = 0;

        // Pass 1: Hitung total permintaan per item_id (mencegah lolos jika item sama dipilih di banyak baris)
        rows.forEach(row => {
            const select = row.querySelector('.item-select');
            const qtyInput = row.querySelector('.item-qty');
            const itemId = select.value;
            const qty = parseFloat(qtyInput.value);

            if (itemId) {
                selectedRowCount++;
                rowCountByItem[itemId] = (rowCountByItem[itemId] || 0) + 1;
                if (!isNaN(qty) && qty > 0) {
                    totalsByItem[itemId] = Math.round(((totalsByItem[itemId] || 0) + qty) * 100) / 100;
                }
            }
        });

        // Pass 2: Validasi setiap baris & kumpulkan pesan error
        const reportedInsufficientItems = new Set();

        rows.forEach((row, idx) => {
            const select = row.querySelector('.item-select');
            const qtyInput = row.querySelector('.item-qty');
            const warning = row.querySelector('.item-stock-warning');
            const itemId = select.value;
            const item = itemsData.find(i => String(i.id) === String(itemId));
            const rawQty = parseFloat(qtyInput.value);

            // Reset border states
            qtyInput.classList.remove('border-rose-500', 'focus:border-rose-500', 'border-zinc-700/80');
            select.classList.remove('border-rose-500', 'border-zinc-700/80');

            if (!item) {
                qtyInput.classList.add('border-zinc-700/80');
                select.classList.add('border-zinc-700/80');
                warning.textContent = '';
                warning.className = 'item-stock-warning text-[11px] text-zinc-400 font-medium mt-1';
                return;
            }

            const stock = parseFloat(item.current_stock) || 0;
            const unit = item.unit || 'unit';

            if (isNaN(rawQty) || rawQty <= 0) {
                qtyInput.classList.add('border-rose-500', 'focus:border-rose-500');
                select.classList.add('border-zinc-700/80');
                warning.textContent = `Jumlah keluar untuk ${item.name} harus lebih dari 0.`;
                warning.className = 'item-stock-warning text-[11px] text-rose-400 font-semibold mt-1';
                errors.push(`Baris ${idx + 1} (${item.name}): jumlah harus lebih dari 0.`);
                return;
            }

            const totalRequested = totalsByItem[itemId] || rawQty;
            totalCost += rawQty * (parseFloat(item.cost_price) || 0);

            if (totalRequested > stock) {
                const deficit = Math.round((totalRequested - stock) * 100) / 100;
                qtyInput.classList.add('border-rose-500', 'focus:border-rose-500');
                select.classList.add('border-rose-500');

                if (rowCountByItem[itemId] > 1) {
                    warning.textContent = `STOK TIDAK CUKUP! Total diminta (${formatStockNumber(totalRequested)} ${unit}) melebihi stok tersedia (${formatStockNumber(stock)} ${unit}), kurang ${formatStockNumber(deficit)} ${unit}.`;
                } else {
                    warning.textContent = `STOK TIDAK CUKUP! Tersedia ${formatStockNumber(stock)} ${unit}, diminta ${formatStockNumber(rawQty)} ${unit} (kurang ${formatStockNumber(deficit)} ${unit}).`;
                }
                warning.className = 'item-stock-warning text-[11px] text-rose-400 font-semibold mt-1';

                if (!reportedInsufficientItems.has(itemId)) {
                    reportedInsufficientItems.add(itemId);
                    errors.push(`${item.name}: stok tersedia ${formatStockNumber(stock)} ${unit}, total diminta ${formatStockNumber(totalRequested)} ${unit} (kurang ${formatStockNumber(deficit)} ${unit}).`);
                }
            } else {
                const remaining = Math.round((stock - totalRequested) * 100) / 100;
                qtyInput.classList.add('border-zinc-700/80');
                select.classList.add('border-zinc-700/80');
                warning.textContent = rowCountByItem[itemId] > 1
                    ? `Sisa stok setelah total ${formatStockNumber(totalRequested)} ${unit}: ${formatStockNumber(remaining)} ${unit}`
                    : `Sisa setelah transaksi: ${formatStockNumber(remaining)} ${unit}`;
                warning.className = 'item-stock-warning text-[11px] text-emerald-400 font-medium mt-1';
            }
        });

        // Update Ringkasan
        document.getElementById('summaryRowCount').textContent = rows.length;
        document.getElementById('summaryTotalCost').textContent = 'Rp ' + Math.round(totalCost).toLocaleString('id-ID');

        // Update Banner & Submit Button
        const banner = document.getElementById('stockValidationBanner');
        const listEl = document.getElementById('stockValidationList');
        const statusBadge = document.getElementById('stockStatusBadge');
        const submitBtn = document.getElementById('submitBtn');

        if (errors.length > 0) {
            listEl.innerHTML = errors.map(err => `<li>${err}</li>`).join('');
            banner.classList.remove('hidden');
            submitBtn.disabled = true;
            statusBadge.textContent = `Stok Tidak Cukup (${errors.length} masalah)`;
            statusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30';
        } else {
            banner.classList.add('hidden');
            listEl.innerHTML = '';
            submitBtn.disabled = false;
            if (selectedRowCount > 0) {
                statusBadge.textContent = 'Stok Mencukupi — Siap Disimpan';
                statusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30';
            } else {
                statusBadge.textContent = 'Pilih bahan baku untuk validasi stok';
                statusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-zinc-800 text-zinc-300';
            }
        }

        return errors.length === 0;
    }

    function addRow(selectedId = '', qty = 1, notes = '') {
        const tbody = document.getElementById('itemsBody');
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td class="py-3 pr-2 align-top">
                <select name="items[${rowIndex}][item_id]" onchange="onItemChange(this)" required
                    class="item-select w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                    ${buildItemOptionsHtml(selectedId)}
                </select>
                <div class="item-stock-warning text-[11px] text-zinc-400 font-medium mt-1"></div>
            </td>
            <td class="py-3 px-2 align-top">
                <div class="flex items-center gap-1">
                    <input type="number" step="0.01" min="0.01" name="items[${rowIndex}][quantity]" value="${qty}" oninput="validateAllStocks()" required
                        class="item-qty w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
                    <span class="item-unit text-[10px] text-zinc-400 font-medium shrink-0">unit</span>
                </div>
            </td>
            <td class="py-3 px-2 align-top">
                <input type="text" name="items[${rowIndex}][notes]" value="${String(notes).replace(/"/g, '&quot;')}" placeholder="Catatan station / pengiriman..."
                    class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-amber-500">
            </td>
            <td class="py-3 pl-2 text-center align-top pt-4">
                <button type="button" onclick="removeRow(this)" class="p-1 text-zinc-600 hover:text-rose-400 transition-colors" title="Hapus baris">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        rowIndex++;
        onItemChange(tr.querySelector('.item-select'));
    }

    function removeRow(btn) {
        const rows = document.querySelectorAll('.item-row');
        if (rows.length > 1) {
            btn.closest('tr').remove();
            validateAllStocks();
        } else {
            alert('Minimal harus ada 1 item bahan baku.');
        }
    }

    document.getElementById('stockOutForm').addEventListener('submit', function(e) {
        if (currentMode === 'distribution') {
            syncDistributionDestination();
            if (!document.getElementById('target_outlet').value) {
                e.preventDefault();
                alert('Silakan pilih Outlet Tujuan distribusi terlebih dahulu.');
                return;
            }
        } else {
            syncOutletDestination();
        }

        if (!validateAllStocks()) {
            e.preventDefault();
            document.getElementById('stockValidationBanner').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // ══════════════════════════════════════════════════
    // KONVERSI EXCEL PEMAKAIAN / DISTRIBUSI
    // ══════════════════════════════════════════════════
    function handleStockOutExcel(files) {
        if (!files || files.length === 0) return;
        const file = files[0];
        const reader = new FileReader();
        const isCsv = file.name.endsWith('.csv') || file.name.endsWith('.txt');

        if (window.XLSX && !isCsv) {
            reader.onload = function(e) {
                try {
                    const data = new Uint8Array(e.target.result);
                    const workbook = XLSX.read(data, { type: 'array' });
                    const sheet = workbook.Sheets[workbook.SheetNames[0]];
                    const jsonRows = XLSX.utils.sheet_to_json(sheet, { header: 1 });
                    populateStockOutTable(jsonRows, file.name);
                } catch (err) {
                    console.error('StockOut Excel parse error:', err);
                    alert('Gagal membaca file Excel.');
                }
            };
            reader.readAsArrayBuffer(file);
        } else {
            reader.onload = function(e) {
                try {
                    const lines = e.target.result.split(/\r?\n/).filter(l => l.trim().length > 0);
                    const rows = lines.map(line => line.split(',').map(c => c.trim().replace(/^"|"$/g, '')));
                    populateStockOutTable(rows, file.name);
                } catch (err) {
                    console.error('StockOut CSV parse error:', err);
                    alert('Gagal membaca file CSV.');
                }
            };
            reader.readAsText(file);
        }
    }

    function populateStockOutTable(rawRows, fileName) {
        if (!rawRows || rawRows.length < 2) {
            alert('File Excel tidak memiliki baris data.');
            return;
        }

        const headers = rawRows[0].map(h => String(h || '').trim().toLowerCase());
        let nameIdx = -1, qtyIdx = -1, notesIdx = -1;

        headers.forEach((h, idx) => {
            if (h.includes('nama') || h.includes('item') || h.includes('bahan') || h.includes('barang')) nameIdx = idx;
            else if (h.includes('qty') || h.includes('jumlah') || h.includes('pakai') || h.includes('keluar')) qtyIdx = idx;
            else if (h.includes('ket') || h.includes('catatan') || h.includes('note') || h.includes('alasan')) notesIdx = idx;
        });

        if (nameIdx === -1) nameIdx = 0;
        if (qtyIdx === -1) qtyIdx = 1;
        if (notesIdx === -1) notesIdx = 2;

        const activeItems = getFilteredItems();
        let addedCount = 0;
        const tbody = document.getElementById('itemsBody');

        const firstRow = tbody.querySelector('.item-row');
        const firstSelect = firstRow ? firstRow.querySelector('.item-select') : null;
        if (firstSelect && (!firstSelect.value || firstSelect.value === '')) {
            tbody.innerHTML = '';
        }

        for (let i = 1; i < rawRows.length; i++) {
            const row = rawRows[i];
            if (!row || row.length === 0) continue;

            const nameRaw = String(row[nameIdx] || '').trim();
            if (!nameRaw) continue;

            const qty = parseFloat(String(row[qtyIdx] || '1').replace(/[^0-9.-]/g, '')) || 1;
            const notes = String(row[notesIdx] || '').trim();

            const matchedItem = activeItems.find(it => {
                const n1 = it.name.toLowerCase();
                const n2 = nameRaw.toLowerCase();
                return n1 === n2 || n1.includes(n2) || n2.includes(n1);
            });

            const selectedItemId = matchedItem ? matchedItem.id : (activeItems[0] ? activeItems[0].id : '');
            addRow(selectedItemId, qty, notes);
            addedCount++;
        }

        const notice = document.getElementById('excelConvertNoticeOut');
        const msg = document.getElementById('excelConvertMessageOut');
        msg.textContent = `Berhasil mengonversi ${addedCount} baris dari file "${fileName}" ke tabel!`;
        notice.style.display = 'flex';
        document.getElementById('stockOutExcelInput').value = '';
        validateAllStocks();
    }

    // Init saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        if (IS_ADMIN) {
            switchTransactionMode(currentMode);
        } else {
            syncOutletDestination();
            refreshAllRowDropdowns(false);
        }
    });
</script>
@endsection
