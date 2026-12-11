@extends('layouts.pos')

@section('title', 'Riwayat & Struk POS')

@section('content')
@php
    $isAdminGudang = auth()->user()->isAdmin();
@endphp

<div class="space-y-4">
    <div class="pos-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-extrabold" style="color:#3e231c;">Riwayat Transaksi &amp; Struk POS</h2>
            <p class="text-xs" style="color:#633b30;">Setiap transaksi POS terhubung langsung dengan mutasi stok keluar di WMS.</p>
        </div>

        <form method="GET" action="{{ route('pos.orders.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode struk / pelanggan"
                   class="rounded-xl px-3 py-2 text-xs focus:outline-none"
                   style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
            <input type="date" name="date" value="{{ request('date') }}"
                   class="rounded-xl px-3 py-2 text-xs focus:outline-none"
                   style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
            @if($isAdminGudang)
                <select name="location_id" class="rounded-xl px-3 py-2 text-xs focus:outline-none"
                        style="background:#fdfbf9;border:1.5px solid #d9c4ab;color:#3e231c;">
                    <option value="all">Semua Lokasi</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>
                            {{ $loc->name }}
                        </option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer" style="background:#3e231c;color:#ffffff;">
                Filter
            </button>
        </form>
    </div>

    <div class="pos-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr style="background:#f5efe8;color:#3e231c;">
                        <th class="py-3 px-4 font-bold">No. Struk &amp; Waktu</th>
                        <th class="py-3 px-4 font-bold">Outlet</th>
                        <th class="py-3 px-4 font-bold">Rincian Pesanan</th>
                        <th class="py-3 px-4 font-bold">Pembayaran</th>
                        <th class="py-3 px-4 font-bold">Ref. Mutasi WMS</th>
                        <th class="py-3 px-4 font-bold text-right">Total</th>
                        <th class="py-3 px-4 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y" style="border-color:#efe4d8;">
                    @forelse($orders as $order)
                        <tr>
                            <td class="py-3.5 px-4">
                                <div class="font-mono font-bold" style="color:#3e231c;">{{ $order->order_code }}</div>
                                <div class="text-[11px]" style="color:#7d5245;">{{ $order->ordered_at->translatedFormat('d M Y, H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold" style="color:#3e231c;">{{ $order->locationModel->name ?? '-' }}</div>
                                <div class="text-[11px]" style="color:#7d5245;">Kasir: {{ $order->user->name ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                @foreach($order->items as $it)
                                    <div class="text-[11px]" style="color:#3e231c;">
                                        {{ $it->quantity }}&times; {{ $it->menu_name }}
                                        @if($it->notes)
                                            <span class="text-[10px] italic" style="color:#7d5245;">({{ $it->notes }})</span>
                                        @endif
                                    </div>
                                @endforeach
                                @if($order->customer_name)
                                    <div class="text-[10px] mt-0.5" style="color:#7d5245;">Pelanggan: {{ $order->customer_name }}</div>
                                @endif
                                @if($order->notes)
                                    <div class="text-[10px] italic mt-0.5" style="color:#633b30;">Catatan: {{ $order->notes }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 uppercase font-bold text-[11px]" style="color:#633b30;">
                                {{ $order->payment_method }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px]">
                                @if($order->stockTransaction)
                                    <a href="{{ route('stock-out.show', $order->stockTransaction) }}" class="underline font-semibold" style="color:#3e231c;">
                                        {{ $order->stockTransaction->transaction_code }}
                                    </a>
                                @else
                                    <span style="color:#9b7062;">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-extrabold tabular-nums" style="color:#3e231c;">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a href="{{ route('pos.orders.show', $order) }}"
                                   class="px-3 py-1.5 rounded-lg text-[11px] font-bold inline-block"
                                   style="background:#f5efe8;color:#3e231c;border:1px solid #d9c4ab;text-decoration:none;">
                                    Lihat Struk
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-xs" style="color:#7d5245;">
                                Belum ada transaksi POS tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="p-4 border-t" style="border-color:#efe4d8;">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
