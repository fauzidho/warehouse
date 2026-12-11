@extends('layouts.app')

@php
    $currUser = auth()->user();
    $isSuperAdmin = $currUser->isSuperAdmin();
    $isAdminGudang = $currUser->isAdmin();
    $userAssignedLoc = $currUser->location ?? ($isAdminGudang ? \App\Models\User::MAIN_WAREHOUSE : 'Outlet Cibeber');
    $selectedOpnameLoc = old('opname_location', request('location', $isAdminGudang ? \App\Models\User::MAIN_WAREHOUSE : $userAssignedLoc));
@endphp

@section('title', 'Form Stock Opname')
@section('page-title', 'Form Stock Opname Bulanan per Lokasi')
@section('page-subtitle', 'Masukkan hasil hitung fisik per lokasi untuk rekonsiliasi dan penyesuaian stok')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    {{-- Read-only Notice untuk Admin Utama --}}
    @if($isSuperAdmin)
        <div class="p-4 rounded-xl bg-amber-950/50 border border-amber-500/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </div>
                <div class="text-xs text-amber-100">
                    <div class="font-bold text-amber-300">Mode Pantau Admin Utama (Read-Only)</div>
                    <div class="text-amber-200/80 mt-0.5">Akun Admin Utama hanya dapat memantau daftar stok dan hasil selisih opname. Input dan penyesuaian opname dilakukan oleh Admin Gudang atau Admin Outlet terkait.</div>
                </div>
            </div>
            <a href="{{ route('adjustments.index') }}" class="px-3.5 py-2 rounded-xl bg-amber-500 text-zinc-950 text-xs font-bold shrink-0 text-center">
                Lihat Riwayat Opname
            </a>
        </div>
    @else
        <!-- Helper Guidance for Staff -->
        <div class="p-4 rounded-xl bg-cyan-950/20 border border-cyan-500/20 flex items-start gap-3">
            <div class="w-7 h-7 rounded-lg bg-cyan-500/10 text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="text-xs text-zinc-300">
                <span class="font-bold text-white">Petunjuk Stock Opname Fisik:</span> Pilih lokasi yang diaudit, lalu hitung jumlah fisik riil di rak penyimpanan/chiller. Masukkan angka hasil hitungan ke kolom <strong class="text-white">Hitung Fisik</strong>. Sistem otomatis menghitung selisih (surplus atau defisit) dan membuat Berita Acara Rekonsiliasi.
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-950/60 border border-rose-500/40 text-xs text-rose-200 space-y-1">
            <div class="font-bold text-rose-300">Gagal menyimpan opname:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Location & Category Filter Bar -->
    <div class="bg-zinc-900/80 border border-zinc-800 rounded-2xl p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="text-xs font-bold text-white">Filter Lokasi &amp; Kategori Opname:</div>
            <div class="text-[11px] text-zinc-400">
                @if($isAdminGudang)
                    Pilih lokasi Gudang atau Outlet yang ingin diperiksa stok fisiknya.
                @else
                    Lokasi opname terkunci pada <strong class="text-emerald-400">{{ $userAssignedLoc }}</strong>.
                @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($isAdminGudang)
                <select id="opnameLocationSelect" onchange="filterOpnameByLocation(this.value)"
                    class="bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 font-semibold focus:outline-none focus:border-cyan-500">
                    @foreach(\App\Models\User::LOCATIONS as $locName)
                        <option value="{{ $locName }}" {{ $selectedOpnameLoc === $locName ? 'selected' : '' }}>
                            {{ $locName === \App\Models\User::MAIN_WAREHOUSE ? '🏢 ' : '☕ ' }}{{ $locName }}
                        </option>
                    @endforeach
                </select>
            @else
                <span class="px-3 py-2 rounded-xl bg-emerald-500/10 text-emerald-300 border border-emerald-500/25 text-xs font-bold">
                    📍 {{ $userAssignedLoc }}
                </span>
            @endif

            <form method="GET" action="{{ route('adjustments.create') }}" class="flex items-center gap-2">
                @if($isAdminGudang)
                    <input type="hidden" name="location" id="filterLocHidden" value="{{ $selectedOpnameLoc }}">
                @endif
                <select name="category_id" onchange="this.form.submit()"
                    class="bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-cyan-500">
                    <option value="">-- Semua Kategori --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <!-- Main Opname Form -->
    <form action="{{ route('adjustments.store') }}" method="POST" id="opnameForm" class="space-y-6">
        @csrf
        <input type="hidden" name="opname_location" id="opnameLocationInput" value="{{ $selectedOpnameLoc }}">

        <div class="bg-zinc-900/80 border border-zinc-800 rounded-2xl p-6">
            <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-cyan-500/20 text-cyan-400 flex items-center justify-center text-xs">1</span>
                Informasi Audit Opname
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="date" class="block text-xs font-semibold text-zinc-300 mb-1.5">Tanggal Audit <span class="text-rose-400">*</span></label>
                    <input type="date" name="date" id="date" value="{{ old('date', $today) }}" required {{ $isSuperAdmin ? 'disabled' : '' }}
                        class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-cyan-500 disabled:opacity-60">
                </div>

                <div>
                    <label for="reference_number" class="block text-xs font-semibold text-zinc-300 mb-1.5">No Dokumen / BA Opname</label>
                    <input type="text" name="reference_number" id="reference_number" value="{{ old('reference_number', 'SO-' . date('Ymd')) }}" {{ $isSuperAdmin ? 'disabled' : '' }}
                        class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 font-mono focus:outline-none focus:border-cyan-500 disabled:opacity-60">
                </div>

                <div>
                    <label for="notes" class="block text-xs font-semibold text-zinc-300 mb-1.5">Catatan Tim Audit</label>
                    <input type="text" name="notes" id="notes" value="{{ old('notes') }}" placeholder="Cth: Opname bulanan tim shift malam..." {{ $isSuperAdmin ? 'disabled' : '' }}
                        class="w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-cyan-500 disabled:opacity-60">
                </div>
            </div>
        </div>

        <!-- Ringkasan Hasil & Selisih Opname -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="p-4 rounded-xl bg-zinc-900/70 border border-zinc-800">
                <div class="text-[11px] font-semibold text-zinc-400 uppercase">Bahan Diperiksa</div>
                <div class="text-xl font-black text-white mt-1" id="summaryTotalItems">0</div>
                <div class="text-[10px] text-zinc-500" id="summaryLocationLabel">{{ $selectedOpnameLoc }}</div>
            </div>
            <div class="p-4 rounded-xl bg-zinc-900/70 border border-zinc-800">
                <div class="text-[11px] font-semibold text-zinc-400 uppercase">Item Ada Selisih</div>
                <div class="text-xl font-black text-amber-400 mt-1" id="summaryDiffItems">0</div>
                <div class="text-[10px] text-zinc-500">Surplus / defisit terdeteksi</div>
            </div>
            <div class="p-4 rounded-xl bg-zinc-900/70 border border-zinc-800">
                <div class="text-[11px] font-semibold text-zinc-400 uppercase">Surplus / Defisit</div>
                <div class="text-sm font-black mt-2 flex items-center gap-2">
                    <span class="text-emerald-400" id="summarySurplusCount">0 lebih</span>
                    <span class="text-zinc-600">&bull;</span>
                    <span class="text-rose-400" id="summaryDeficitCount">0 kurang</span>
                </div>
            </div>
            <div class="p-4 rounded-xl bg-zinc-900/70 border border-zinc-800">
                <div class="text-[11px] font-semibold text-zinc-400 uppercase">Estimasi Dampak Selisih</div>
                <div class="text-lg font-black text-cyan-400 mt-1" id="summaryCostImpact">Rp 0</div>
                <div class="text-[10px] text-zinc-500">Nilai absolut selisih stok</div>
            </div>
        </div>

        <!-- Inventory List for Physical Counting -->
        <div class="bg-zinc-900/80 border border-zinc-800 rounded-2xl p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-cyan-500/20 text-cyan-400 flex items-center justify-center text-xs">2</span>
                        {{ $isSuperAdmin ? 'Daftar Stok & Simulasi Selisih (Read-Only)' : 'Input Hitungan Fisik Aktual per Lokasi' }}
                    </h3>
                    <p class="text-[11px] text-zinc-400 mt-0.5">
                        @if($isSuperAdmin)
                            Tampilan read-only untuk Admin Utama. Kolom hitungan fisik tidak dapat diubah.
                        @else
                            Sistem otomatis mengisi stok fisik awal sesuai sistem. Ubah angka kolom <strong>Hitung Fisik</strong> jika ada selisih.
                        @endif
                    </p>
                </div>

                @if(!$isSuperAdmin)
                    <div class="flex items-center gap-2">
                        <input type="file" id="opnameExcelInput" accept=".xlsx, .xls, .csv" class="hidden" onchange="handleOpnameExcel(this.files)">
                        <button type="button" onclick="document.getElementById('opnameExcelInput').click()"
                            class="px-3 py-1.5 rounded-lg bg-zinc-850 hover:bg-zinc-800 text-cyan-300 border border-cyan-500/30 hover:border-cyan-500/60 text-xs font-semibold flex items-center gap-1.5 transition-all shadow-sm"
                            title="Unggah file Excel hasil hitung audit untuk otomatis mengisi kolom fisik">
                            <svg class="w-3.5 h-3.5 text-cyan-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Konversi dari Excel Opname
                        </button>
                    </div>
                @endif
            </div>

            <!-- Banner Notifikasi Konversi Excel Opname -->
            <div id="excelConvertNoticeOpname" style="display:none;" class="mb-4 p-3 rounded-xl bg-cyan-950/40 border border-cyan-500/30 flex items-center justify-between text-xs text-cyan-300">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-cyan-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span id="excelConvertMessageOpname">Berhasil mengonversi data hitung fisik dari Excel!</span>
                </div>
                <button type="button" onclick="this.parentElement.style.display='none'" class="text-cyan-400 hover:text-cyan-200 text-base font-bold">&times;</button>
            </div>

            <div id="emptyLocationOpnameNotice" class="hidden p-8 text-center text-xs text-zinc-400 bg-zinc-950 border border-zinc-800 rounded-xl mb-3">
                Belum ada bahan baku terdaftar pada lokasi ini.
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-zinc-800 text-zinc-400 font-semibold uppercase tracking-wider text-[10px]">
                            <th class="pb-3 w-4/12">Bahan Baku</th>
                            <th class="pb-3 text-center w-2/12">Stok Sistem</th>
                            <th class="pb-3 text-center w-2/12">Hitung Fisik (Aktual)</th>
                            <th class="pb-3 text-center w-2/12">Selisih (+/-)</th>
                            <th class="pb-3 w-3/12">Keterangan / Alasan Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800/60">
                        @foreach($items as $idx => $it)
                            @php
                                $itemLocName = $it->locationModel?->name ?? \App\Models\User::MAIN_WAREHOUSE;
                            @endphp
                            <tr class="opname-row hover:bg-zinc-850/50 transition-colors"
                                data-location="{{ $itemLocName }}"
                                data-cost="{{ $it->cost_price ?? 0 }}">
                                <td class="py-3.5 pr-2">
                                    <input type="hidden" name="adjustments[{{ $idx }}][item_id]" value="{{ $it->id }}" class="row-input">
                                    <div class="font-bold text-white">{{ $it->name }}</div>
                                    <div class="text-[10px] text-zinc-500">
                                        {{ $it->category->name }} &bull; <span class="text-emerald-400/80">{{ $itemLocName }}</span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-2 text-center font-mono">
                                    <span class="system-stock text-zinc-300 font-bold" data-val="{{ $it->current_stock }}">
                                        {{ (float)$it->current_stock == (int)$it->current_stock ? number_format($it->current_stock, 0, ',', '.') : rtrim(rtrim(number_format($it->current_stock, 2, ',', '.'), '0'), ',') }}
                                    </span>
                                    <span class="text-[10px] text-zinc-500">{{ $it->unit }}</span>
                                </td>

                                <td class="py-3.5 px-2 text-center">
                                    <div class="flex items-center justify-center gap-1 max-w-[140px] mx-auto">
                                        <input type="number" step="0.01" min="0"
                                            name="adjustments[{{ $idx }}][physical_stock]"
                                            value="{{ old('adjustments.' . $idx . '.physical_stock', $it->current_stock) }}"
                                            oninput="calcDiff(this, {{ $it->current_stock }})"
                                            {{ $isSuperAdmin ? 'disabled' : '' }}
                                            class="physical-input row-input w-24 bg-zinc-950 border border-zinc-700/80 rounded-xl px-2.5 py-1.5 text-center text-xs text-zinc-100 font-bold focus:outline-none focus:border-cyan-500 disabled:opacity-60 disabled:cursor-not-allowed">
                                        <span class="text-[10px] text-zinc-400">{{ $it->unit }}</span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-2 text-center font-mono">
                                    <span class="diff-badge px-2 py-0.5 rounded text-[11px] font-bold bg-zinc-800 text-zinc-400">
                                        0
                                    </span>
                                </td>

                                <td class="py-3.5 pl-2">
                                    <input type="text" name="adjustments[{{ $idx }}][reason]"
                                        value="{{ old('adjustments.' . $idx . '.reason') }}"
                                        placeholder="{{ $isSuperAdmin ? 'Read-only' : 'Alasan selisih jika ada...' }}"
                                        {{ $isSuperAdmin ? 'disabled' : '' }}
                                        class="row-input w-full bg-zinc-950 border border-zinc-700/80 rounded-xl px-3 py-1.5 text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-cyan-500 disabled:opacity-60 disabled:cursor-not-allowed">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('adjustments.index') }}" class="px-5 py-2.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-semibold transition-all">
                {{ $isSuperAdmin ? 'Kembali ke Riwayat' : 'Batal' }}
            </a>
            @if(!$isSuperAdmin)
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-zinc-950 text-xs font-bold btn-primary-glow active:scale-95">
                    Simpan &amp; Sesuaikan Stok
                </button>
            @endif
        </div>
    </form>
</div>

<script>
    const IS_SUPER_ADMIN = @json($isSuperAdmin);
    let activeOpnameLocation = @json($selectedOpnameLoc);

    function filterOpnameByLocation(loc) {
        activeOpnameLocation = loc;
        const hiddenInput = document.getElementById('opnameLocationInput');
        if (hiddenInput) hiddenInput.value = loc;
        const filterLocHidden = document.getElementById('filterLocHidden');
        if (filterLocHidden) filterLocHidden.value = loc;
        document.getElementById('summaryLocationLabel').textContent = loc;

        let visibleCount = 0;
        document.querySelectorAll('.opname-row').forEach(row => {
            const match = row.dataset.location === loc;
            row.style.display = match ? '' : 'none';
            // Nonaktifkan input baris lokasi lain agar tidak ikut terkirim saat submit
            row.querySelectorAll('.row-input').forEach(inp => {
                inp.disabled = IS_SUPER_ADMIN || !match;
            });
            if (match) visibleCount++;
        });

        const emptyNotice = document.getElementById('emptyLocationOpnameNotice');
        if (emptyNotice) {
            emptyNotice.classList.toggle('hidden', visibleCount > 0);
        }
        recalcOpnameSummary();
    }

    function calcDiff(inputElem, systemStock) {
        const row = inputElem.closest('.opname-row');
        const physicalVal = parseFloat(inputElem.value) || 0;
        const diff = physicalVal - systemStock;
        const badge = row.querySelector('.diff-badge');

        const absDiff = Math.abs(diff);
        const formattedDiff = absDiff % 1 === 0
            ? absDiff.toString()
            : absDiff.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });

        if (absDiff < 0.001) {
            badge.textContent = '0';
            badge.className = 'diff-badge px-2 py-0.5 rounded text-[11px] font-bold bg-zinc-800 text-zinc-400';
        } else if (diff > 0) {
            badge.textContent = '+' + formattedDiff;
            badge.className = 'diff-badge px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/40';
        } else {
            badge.textContent = '-' + formattedDiff;
            badge.className = 'diff-badge px-2 py-0.5 rounded text-[11px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/40';
        }

        recalcOpnameSummary();
    }

    function recalcOpnameSummary() {
        let totalItems = 0;
        let diffItems = 0;
        let surplusCount = 0;
        let deficitCount = 0;
        let costImpact = 0;

        document.querySelectorAll('.opname-row').forEach(row => {
            if (row.style.display === 'none') return;
            totalItems++;

            const sysEl = row.querySelector('.system-stock');
            const physEl = row.querySelector('.physical-input');
            const sysVal = sysEl ? (parseFloat(sysEl.dataset.val) || 0) : 0;
            const physVal = physEl ? (parseFloat(physEl.value) || 0) : sysVal;
            const cost = parseFloat(row.dataset.cost) || 0;
            const diff = physVal - sysVal;

            if (Math.abs(diff) > 0.001) {
                diffItems++;
                if (diff > 0) surplusCount++;
                else deficitCount++;
                costImpact += Math.abs(diff * cost);
            }
        });

        document.getElementById('summaryTotalItems').textContent = totalItems;
        document.getElementById('summaryDiffItems').textContent = diffItems;
        document.getElementById('summarySurplusCount').textContent = `${surplusCount} lebih`;
        document.getElementById('summaryDeficitCount').textContent = `${deficitCount} kurang`;
        document.getElementById('summaryCostImpact').textContent = 'Rp ' + Math.round(costImpact).toLocaleString('id-ID');
    }

    // ══════════════════════════════════════════════════
    // KONVERSI EXCEL HASIL AUDIT KE TABEL OPNAME
    // ══════════════════════════════════════════════════
    function handleOpnameExcel(files) {
        if (IS_SUPER_ADMIN || !files || files.length === 0) return;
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
                    populateOpnameFromExcel(jsonRows, file.name);
                } catch (err) {
                    console.error('Opname Excel parse error:', err);
                    alert('Gagal membaca file Excel opname.');
                }
            };
            reader.readAsArrayBuffer(file);
        } else {
            reader.onload = function(e) {
                try {
                    const lines = e.target.result.split(/\r?\n/).filter(l => l.trim().length > 0);
                    const rows = lines.map(line => line.split(',').map(c => c.trim().replace(/^"|"$/g, '')));
                    populateOpnameFromExcel(rows, file.name);
                } catch (err) {
                    console.error('Opname CSV parse error:', err);
                    alert('Gagal membaca file CSV.');
                }
            };
            reader.readAsText(file);
        }
    }

    function populateOpnameFromExcel(rawRows, fileName) {
        if (!rawRows || rawRows.length < 2) {
            alert('File Excel tidak memiliki baris data.');
            return;
        }

        const headers = rawRows[0].map(h => String(h || '').trim().toLowerCase());
        let nameIdx = -1, physicalIdx = -1, reasonIdx = -1;

        headers.forEach((h, idx) => {
            if (h.includes('nama') || h.includes('item') || h.includes('bahan') || h.includes('barang')) nameIdx = idx;
            else if (h.includes('fisik') || h.includes('hitung') || h.includes('aktual') || h.includes('real')) physicalIdx = idx;
            else if (h.includes('ket') || h.includes('alasan') || h.includes('sebab') || h.includes('note')) reasonIdx = idx;
        });

        if (nameIdx === -1) nameIdx = 0;
        if (physicalIdx === -1) physicalIdx = 1;
        if (reasonIdx === -1) reasonIdx = 2;

        let matchedCount = 0;
        const rows = document.querySelectorAll('.opname-row');

        rows.forEach(tr => {
            if (tr.style.display === 'none') return;
            const nameEl = tr.querySelector('.font-bold.text-white');
            if (!nameEl) return;
            const itemName = nameEl.textContent.trim().toLowerCase();

            for (let i = 1; i < rawRows.length; i++) {
                const r = rawRows[i];
                if (!r || r.length === 0) continue;
                const rowName = String(r[nameIdx] || '').trim().toLowerCase();
                if (!rowName) continue;

                if (itemName === rowName || itemName.includes(rowName) || rowName.includes(itemName)) {
                    const physicalVal = parseFloat(String(r[physicalIdx] || '0').replace(/[^0-9.-]/g, '')) || 0;
                    const reasonVal = String(r[reasonIdx] || '').trim();

                    const inputFisik = tr.querySelector('.physical-input');
                    const reasonInput = tr.querySelector('input[name*="[reason]"]');
                    const systemStockEl = tr.querySelector('.system-stock');
                    const sysVal = systemStockEl ? parseFloat(systemStockEl.getAttribute('data-val')) || 0 : 0;

                    if (inputFisik) {
                        inputFisik.value = physicalVal;
                        calcDiff(inputFisik, sysVal);
                    }
                    if (reasonInput && reasonVal) {
                        reasonInput.value = reasonVal;
                    }
                    matchedCount++;
                    break;
                }
            }
        });

        const notice = document.getElementById('excelConvertNoticeOpname');
        const msg = document.getElementById('excelConvertMessageOpname');
        msg.textContent = `Berhasil mengonversi dan mencocokkan ${matchedCount} bahan di ${activeOpnameLocation} dari file "${fileName}"!`;
        notice.style.display = 'flex';
        document.getElementById('opnameExcelInput').value = '';
    }

    document.addEventListener('DOMContentLoaded', function() {
        filterOpnameByLocation(activeOpnameLocation);
    });
</script>
@endsection
