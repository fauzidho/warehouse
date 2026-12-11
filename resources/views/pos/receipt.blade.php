@extends('layouts.pos')

@section('title', 'Struk ' . $order->order_code)

@section('content')
<div class="max-w-md mx-auto space-y-4">

    <div class="no-print flex items-center justify-between">
        <a href="{{ route('pos.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold"
           style="background:#ffffff;color:#3e231c;border:1.5px solid #c4ac91;text-decoration:none;">
            &larr; Kembali ke Kasir
        </a>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl text-xs font-extrabold cursor-pointer"
                style="background:#3e231c;color:#ffffff;">
            Cetak Struk
        </button>
    </div>

    {{-- Struk Thermal --}}
    <div class="pos-card p-6 font-mono text-xs space-y-4" style="background:#ffffff;color:#18181b;">
        <div class="text-center space-y-1 pb-3 border-b border-dashed" style="border-color:#c4ac91;">
            <div class="text-base font-black tracking-tight" style="color:#3e231c;">HALF KOPI</div>
            <div class="font-bold text-xs" style="color:#3e231c;">{{ $order->locationModel->name ?? $activeLocation->name }}</div>
            <div class="text-[11px]" style="color:#633b30;">{{ $order->locationModel->address ?: '-' }}</div>
        </div>

        <div class="space-y-1 text-[11px] pb-3 border-b border-dashed" style="border-color:#c4ac91;">
            <div class="flex justify-between">
                <span>No. Struk</span>
                <span class="font-bold">{{ $order->order_code }}</span>
            </div>
            <div class="flex justify-between">
                <span>Tanggal</span>
                <span>{{ $order->ordered_at->translatedFormat('d/m/Y H:i') }}</span>
            </div>
            <div class="flex justify-between">
                <span>Kasir</span>
                <span>{{ $order->user->name ?? '-' }}</span>
            </div>
            @if($order->customer_name)
            <div class="flex justify-between">
                <span>Pelanggan</span>
                <span>{{ $order->customer_name }}</span>
            </div>
            @endif
            @if($order->notes)
            <div class="flex justify-between gap-4">
                <span>Catatan</span>
                <span class="text-right italic">{{ $order->notes }}</span>
            </div>
            @endif
        </div>

        <div class="space-y-2 pb-3 border-b border-dashed" style="border-color:#c4ac91;">
            @foreach($order->items as $it)
                <div>
                    <div class="font-bold">{{ $it->menu_name }}</div>
                    <div class="flex justify-between text-[11px]" style="color:#52525b;">
                        <span>{{ $it->quantity }} &times; Rp {{ number_format($it->unit_price, 0, ',', '.') }}</span>
                        <span class="font-bold" style="color:#18181b;">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($it->notes)
                        <div class="text-[10px] italic" style="color:#7d5245;">Catatan: {{ $it->notes }}</div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="space-y-1 text-[11px]">
            <div class="flex justify-between">
                <span>Subtotal</span>
                <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($order->discount > 0)
            <div class="flex justify-between">
                <span>Diskon</span>
                <span>-Rp {{ number_format($order->discount, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="flex justify-between text-sm font-black pt-1 border-t" style="border-color:#e4e4e7;color:#3e231c;">
                <span>TOTAL</span>
                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between pt-1">
                <span>Bayar ({{ strtoupper($order->payment_method) }})</span>
                <span>Rp {{ number_format($order->cash_received, 0, ',', '.') }}</span>
            </div>
            @if($order->payment_method === 'cash')
            <div class="flex justify-between font-bold">
                <span>Kembalian</span>
                <span>Rp {{ number_format($order->change_amount, 0, ',', '.') }}</span>
            </div>
            @endif
        </div>

        <div class="pt-3 border-t border-dashed text-center text-[10px] space-y-1" style="border-color:#c4ac91;color:#71717a;">
            @if($order->stockTransaction)
                <div>Mutasi Stok WMS: {{ $order->stockTransaction->transaction_code }}</div>
            @endif
            <div>Terima kasih telah berkunjung ke Half Kopi</div>
        </div>
    </div>

    @if($order->stockTransaction && $order->stockTransaction->items->isNotEmpty())
        <div class="no-print pos-card p-4 space-y-2">
            <div class="text-xs font-extrabold" style="color:#3e231c;">Bahan Baku Terpotong Otomatis (WMS)</div>
            <div class="space-y-1">
                @foreach($order->stockTransaction->items as $stItem)
                    @php
                        $fmtQty = (float)$stItem->quantity == (int)$stItem->quantity
                            ? number_format($stItem->quantity, 0, ',', '.')
                            : rtrim(rtrim(number_format($stItem->quantity, 2, ',', '.'), '0'), ',');
                    @endphp
                    <div class="flex justify-between text-xs" style="color:#633b30;">
                        <span>{{ $stItem->item->name ?? '-' }}</span>
                        <span class="font-mono font-bold">-{{ $fmtQty }} {{ $stItem->item->unit ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
