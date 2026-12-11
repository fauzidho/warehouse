@extends('layouts.pos')

@section('title', 'Menu & Resep POS')

@section('content')
@php
    $isAdminGudang = auth()->user()->isAdmin();
@endphp

<div class="grid grid-cols-1 {{ $isAdminGudang ? 'lg:grid-cols-12' : '' }} gap-6 items-start">

    @if($isAdminGudang)
    {{-- FORM TAMBAH MENU & RESEP --}}
    <div class="lg:col-span-5 pos-card p-5 space-y-4">
        <div>
            <h2 class="text-base font-extrabold" style="color:#3e231c;">Tambah Menu &amp; Resep POS</h2>
            <p class="text-xs mt-0.5" style="color:#633b30;">
                Hubungkan setiap menu dengan bahan baku WMS agar stok outlet otomatis berkurang saat terjual.
            </p>
        </div>

        <form action="{{ route('pos.menus.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold mb-1" style="color:#3e231c;">Nama Menu <span style="color:#be123c;">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Cth: Es Kopi Susu Gula Aren"
                       class="w-full rounded-xl px-3.5 py-2 text-xs focus:outline-none"
                       style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1" style="color:#3e231c;">Kategori <span style="color:#be123c;">*</span></label>
                    <input type="text" name="category" value="{{ old('category', 'Kopi') }}" list="posCategoryList" required
                           class="w-full rounded-xl px-3.5 py-2 text-xs focus:outline-none"
                           style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
                    <datalist id="posCategoryList">
                        <option value="Kopi">
                        <option value="Non-Kopi">
                        <option value="Makanan">
                        <option value="Snack">
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1" style="color:#3e231c;">Harga Jual (Rp) <span style="color:#be123c;">*</span></label>
                    <input type="number" name="price" min="0" step="500" value="{{ old('price', 25000) }}" required
                           class="w-full rounded-xl px-3.5 py-2 text-xs tabular-nums focus:outline-none"
                           style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold mb-1" style="color:#3e231c;">Keterangan Singkat</label>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="Opsional"
                       class="w-full rounded-xl px-3.5 py-2 text-xs focus:outline-none"
                       style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
            </div>

            <div class="pt-2 border-t space-y-2.5" style="border-color:#efe4d8;">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-extrabold" style="color:#3e231c;">Resep Bahan Baku (Per 1 Porsi)</div>
                        <div class="text-[11px]" style="color:#7d5245;">Samakan nama bahan dengan katalog WMS (mendukung desimal, cth: 0.02 kg)</div>
                    </div>
                    <button type="button" onclick="addIngredientRow()"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer"
                            style="background:#f5efe8;color:#3e231c;border:1px solid #d9c4ab;">
                        + Bahan
                    </button>
                </div>

                <datalist id="wmsItemsDatalist">
                    @foreach($wmsItems as $wi)
                        <option value="{{ $wi->name }}" data-unit="{{ $wi->unit }}">{{ $wi->name }} ({{ $wi->unit }})</option>
                    @endforeach
                </datalist>

                <div id="ingredientRows" class="space-y-2">
                    <div class="grid grid-cols-12 gap-2 items-center ingredient-row">
                        <div class="col-span-6">
                            <input type="text" name="ingredients[0][item_name]" list="wmsItemsDatalist"
                                   placeholder="Nama bahan di WMS" oninput="syncUnitFromDatalist(this)"
                                   class="w-full rounded-lg px-2.5 py-1.5 text-xs focus:outline-none"
                                   style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" min="0.01" name="ingredients[0][quantity]"
                                   placeholder="Qty"
                                   class="w-full rounded-lg px-2.5 py-1.5 text-xs tabular-nums focus:outline-none"
                                   style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
                        </div>
                        <div class="col-span-2">
                            <input type="text" name="ingredients[0][unit]" value="kg" placeholder="Unit"
                                   class="unit-input w-full rounded-lg px-2 py-1.5 text-xs focus:outline-none"
                                   style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
                        </div>
                        <div class="col-span-1 text-center">
                            <button type="button" onclick="removeIngredientRow(this)" class="text-xs font-bold cursor-pointer" style="color:#be123c;">&times;</button>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-extrabold cursor-pointer" style="background:#3e231c;color:#ffffff;">
                Simpan Menu POS
            </button>
        </form>
    </div>
    @endif

    {{-- DAFTAR MENU & RESEP --}}
    <div class="{{ $isAdminGudang ? 'lg:col-span-7' : '' }} pos-card overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between" style="border-color:#efe4d8;">
            <div>
                <h2 class="text-base font-extrabold" style="color:#3e231c;">Daftar Menu &amp; Resep POS</h2>
                <p class="text-[11px]" style="color:#7d5245;">{{ $menus->count() }} menu terdaftar</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr style="background:#f5efe8;color:#3e231c;">
                        <th class="py-3 px-4 font-bold">Menu</th>
                        <th class="py-3 px-4 font-bold">Resep Bahan (Per Porsi)</th>
                        <th class="py-3 px-4 font-bold text-right">Harga</th>
                        @if($isAdminGudang)
                            <th class="py-3 px-4 font-bold text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y" style="border-color:#efe4d8;">
                    @forelse($menus as $m)
                        <tr>
                            <td class="py-3.5 px-4 align-top">
                                <div class="font-bold text-sm" style="color:#3e231c;">{{ $m->name }}</div>
                                <div class="text-[11px]" style="color:#7d5245;">{{ $m->category }}</div>
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                @forelse($m->ingredients as $ing)
                                    @php
                                        $fmtIngQty = (float)$ing->quantity == (int)$ing->quantity
                                            ? number_format($ing->quantity, 0, ',', '.')
                                            : rtrim(rtrim(number_format($ing->quantity, 2, ',', '.'), '0'), ',');
                                    @endphp
                                    <div class="text-[11px]" style="color:#633b30;">
                                        &bull; <strong>{{ $ing->item_name }}</strong>: {{ $fmtIngQty }} {{ $ing->unit }}
                                    </div>
                                @empty
                                    <span class="text-[11px] italic" style="color:#9b7062;">Tanpa pemotongan stok bahan</span>
                                @endforelse
                            </td>
                            <td class="py-3.5 px-4 text-right font-extrabold tabular-nums align-top" style="color:#3e231c;">
                                Rp {{ number_format($m->price, 0, ',', '.') }}
                            </td>
                            @if($isAdminGudang)
                                <td class="py-3.5 px-4 text-right align-top">
                                    <form action="{{ route('pos.menus.destroy', $m) }}" method="POST"
                                          onsubmit="return confirm('Hapus menu {{ addslashes($m->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer"
                                                style="background:#fff1f2;color:#be123c;border:1px solid #fecdd3;">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdminGudang ? 4 : 3 }}" class="py-10 text-center text-xs" style="color:#7d5245;">
                                Belum ada menu POS. Tambahkan menu pertama Anda di formulir sebelah kiri.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    let ingIndex = 1;
    const wmsUnitMap = @json($wmsItems->pluck('unit', 'name'));

    function syncUnitFromDatalist(input) {
        const row = input.closest('.ingredient-row');
        const unitInput = row.querySelector('.unit-input');
        if (wmsUnitMap[input.value]) {
            unitInput.value = wmsUnitMap[input.value];
        }
    }

    function addIngredientRow() {
        const wrap = document.getElementById('ingredientRows');
        const div = document.createElement('div');
        div.className = 'grid grid-cols-12 gap-2 items-center ingredient-row';
        div.innerHTML = `
            <div class="col-span-6">
                <input type="text" name="ingredients[${ingIndex}][item_name]" list="wmsItemsDatalist"
                       placeholder="Nama bahan di WMS" oninput="syncUnitFromDatalist(this)"
                       class="w-full rounded-lg px-2.5 py-1.5 text-xs focus:outline-none"
                       style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
            </div>
            <div class="col-span-3">
                <input type="number" step="0.01" min="0.01" name="ingredients[${ingIndex}][quantity]"
                       placeholder="Qty"
                       class="w-full rounded-lg px-2.5 py-1.5 text-xs tabular-nums focus:outline-none"
                       style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
            </div>
            <div class="col-span-2">
                <input type="text" name="ingredients[${ingIndex}][unit]" value="kg" placeholder="Unit"
                       class="unit-input w-full rounded-lg px-2 py-1.5 text-xs focus:outline-none"
                       style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
            </div>
            <div class="col-span-1 text-center">
                <button type="button" onclick="removeIngredientRow(this)" class="text-xs font-bold cursor-pointer" style="color:#be123c;">&times;</button>
            </div>
        `;
        wrap.appendChild(div);
        ingIndex++;
    }

    function removeIngredientRow(btn) {
        const rows = document.querySelectorAll('.ingredient-row');
        if (rows.length > 1) {
            btn.closest('.ingredient-row').remove();
        } else {
            btn.closest('.ingredient-row').querySelectorAll('input').forEach(i => {
                if (!i.classList.contains('unit-input')) i.value = '';
            });
        }
    }
</script>
@endsection
