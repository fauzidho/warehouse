@extends('layouts.pos')

@section('title', 'Pengaturan Outlet & Alamat POS')

@section('content')
@php
    $isAdminGudang = auth()->user()->isAdmin();
@endphp

<div class="max-w-2xl mx-auto space-y-5">
    <div class="pos-card p-6 space-y-5">
        <div>
            <h2 class="text-base font-extrabold" style="color:#3e231c;">Pengaturan Outlet &amp; Alamat POS</h2>
            <p class="text-xs mt-1" style="color:#633b30;">
                @if($isAdminGudang)
                    Pilih data outlet WMS yang digunakan terminal POS ini serta atur alamat yang tampil pada struk transaksi.
                @else
                    Akun Anda terikat ke <strong>{{ $activeLocation->name }}</strong>. Anda dapat memperbarui alamat struk untuk outlet ini.
                @endif
            </p>
        </div>

        <form action="{{ route('pos.settings.update') }}" method="POST" class="space-y-4">
            @csrf

            @if($isAdminGudang)
                <div>
                    <label for="location_id" class="block text-xs font-bold mb-1.5" style="color:#3e231c;">
                        Data Outlet WMS yang Digunakan
                    </label>
                    <select name="location_id" id="location_id" onchange="onLocationChange()"
                            class="w-full rounded-xl px-3.5 py-2.5 text-xs font-semibold focus:outline-none"
                            style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}"
                                    data-address="{{ $loc->address ?? '' }}"
                                    {{ $activeLocation->id === $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} ({{ $loc->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="p-3.5 rounded-xl text-xs" style="background:#f8f3ed;border:1px solid #e5d5c3;">
                    <div class="font-bold" style="color:#3e231c;">Outlet Terhubung: {{ $activeLocation->name }}</div>
                    <div class="text-[11px] mt-0.5" style="color:#633b30;">Kode: {{ $activeLocation->code }} (Terkunci sesuai akun outlet)</div>
                </div>
            @endif

            <div>
                <label for="address" class="block text-xs font-bold mb-1.5" style="color:#3e231c;">
                    Alamat Outlet (Tampil di Header POS &amp; Struk)
                </label>
                <input type="text" name="address" id="address"
                       value="{{ old('address', $activeLocation->address) }}"
                       placeholder="Cth: Jl. Kemang Raya No. 12, Jakarta Selatan"
                       class="w-full rounded-xl px-3.5 py-2.5 text-xs focus:outline-none"
                       style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('pos.index') }}" class="px-4 py-2 rounded-xl text-xs font-semibold"
                   style="background:#f5efe8;color:#3e231c;text-decoration:none;">
                    Kembali ke Kasir
                </a>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-extrabold cursor-pointer"
                        style="background:#3e231c;color:#ffffff;">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>

@if($isAdminGudang)
<script>
    function onLocationChange() {
        const sel = document.getElementById('location_id');
        const opt = sel.options[sel.selectedIndex];
        document.getElementById('address').value = opt?.dataset.address || '';
    }
</script>
@endif
@endsection
