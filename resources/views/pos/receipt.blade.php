@extends('layouts.pos')
@section('title','Struk ' . $order->order_code)
@section('content')
<style>
.hcr{max-width:490px;margin:24px auto;color:#402319;font:14px/1.6 "Plus Jakarta Sans",system-ui,sans-serif;overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
.hcr .tools,.hcr .pair{display:flex;align-items:center;justify-content:space-between;gap:10px}
.hcr .tools{flex-wrap:wrap;margin:0 0 18px;font-weight:650}
.hcr a{color:inherit;text-decoration:none}
.hcr button{background:#46241a;color:#fff9ef;padding:12px 18px;border:0;border-radius:12px;font:bold 14px system-ui;cursor:pointer}
.hcr .paper{border-radius:21px;background:#fffdf9;box-shadow:0 15px 36px #572a1512;overflow:hidden}
.hcr .paper>div{margin:0 7%;padding:19px 0;border-bottom:1px dashed #d8bfa5}
.hcr .paper>div:first-child{margin:0;padding:28px 7%;background:linear-gradient(120deg,#321b15,#754730);color:#fff6e8;text-align:center;border:0}
.hcr .paper>div:last-child{text-align:center;border:0;color:#815c45;font-size:13px}
.hcr .brandhc{font:bold 31px Georgia;margin:0 0 9px}
.hcr .brandhc:before{content:"HC";display:block;width:46px;margin:0 auto 12px;background:#efd0a6;color:#442416;font: bold 18px/46px Georgia;border-radius:50%}
.hcr .pair{align-items:baseline;margin:4px 0}
.hcr .pair span:last-child{text-align:right;font-weight:650}
.hcr .grandhc{font-size:20px;font-weight:800;padding:12px;background:#f4e6d5;border-radius:10px;margin:12px 0}
.hcr .mutedhc{color:#795745;font-size:13px}
.hcr .stockhc{margin:18px 0;background:#ffffff70;padding:18px;border:1px solid #dbc4ad;border-radius:15px}
.hcr .boldhc{font-weight:750}
.hcr .paper>div:nth-child(3)>div{break-inside:avoid;margin:6px 0}
@media print{
 @page{margin:3mm}
 html,body,.pos-shell,.pos-workspace,main,.hcr,.hcr .paper{display:block!important;background:white!important;height:auto!important;min-height:0!important;overflow:visible!important;padding:0!important;margin:0!important;box-shadow:none!important;border-radius:0!important}
 .no-print,.pos-rail,.hcr .brandhc:before{display:none!important}
 .hcr{width:100%;max-width:72mm;margin:auto!important}
 .hcr .paper *{color:black!important;background:white!important;font:10pt/1.4 monospace;border-color:black!important}
 .hcr .paper>div{margin:0!important;padding:7px 0!important}
 .hcr .paper .grandhc{padding:3px 0;margin:5px 0}
 .hcr .paper .grandhc span,.hcr .paper .brandhc{font-weight:bold;font-size:12pt}
 .hcr .paper>div:nth-child(4),.hcr .pair{break-inside:avoid}
}
</style>
<div class="hcr">
<div class="tools no-print"><a href="{{ route('pos.orders.index') }}">← Riwayat</a><a href="{{ route('pos.index') }}">Ke kasir</a><button type="button" onclick="window.print()">Cetak struk</button></div>
<div class="paper">
        <div>
            <div class="brandhc">Half Coffee</div>
            <div class="boldhc">{{ $order->locationModel->name ?? $activeLocation->name }}</div>
            <div>{{ $order->locationModel->address ?? '-' }}</div>
        </div>

        <div>
            <div class="pair">
                <span>No. Struk</span>
                <span class="boldhc">{{ $order->order_code }}</span>
            </div>
            <div class="pair">
                <span>Tanggal</span>
                <span>{{ $order->ordered_at->translatedFormat('d/m/Y H:i') }}</span>
            </div>
            <div class="pair">
                <span>Kasir</span>
                <span>{{ $order->user->name ?? '-' }}</span>
            </div>
            @if($order->customer_name)
            <div class="pair">
                <span>Pelanggan</span>
                <span>{{ $order->customer_name }}</span>
            </div>
            @endif
            @if($order->notes)
            <div class="pair">
                <span>Catatan</span>
                <span class="mutedhc">{{ $order->notes }}</span>
            </div>
            @endif
        </div>

        <div>
            @foreach($order->items as $it)
                <div>
                    <div class="boldhc">{{ $it->menu_name }}</div>
                    <div class="pair">
                        <span>{{ $it->quantity }} &times; Rp {{ number_format($it->unit_price, 0, ',', '.') }}</span>
                        <span class="boldhc">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($it->notes)
                        <div class="mutedhc">Catatan: {{ $it->notes }}</div>
                    @endif
                </div>
            @endforeach
        </div>

        <div>
            <div class="pair">
                <span>Subtotal</span>
                <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($order->discount > 0)
            <div class="pair">
                <span>Diskon</span>
                <span>-Rp {{ number_format($order->discount, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="pair grandhc">
                <span>TOTAL</span>
                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="pair">
                <span>Bayar ({{ strtoupper($order->payment_method) }})</span>
                <span>Rp {{ number_format($order->cash_received, 0, ',', '.') }}</span>
            </div>
            @if($order->payment_method === 'cash')
            <div class="pair">
                <span>Kembalian</span>
                <span>Rp {{ number_format($order->change_amount, 0, ',', '.') }}</span>
            </div>
            @endif
        </div>

        <div class="">
            @if($order->stockTransaction)
                <div class="no-print">Mutasi Stok WMS: {{ $order->stockTransaction->transaction_code }}</div>
            @endif
            <div>Terima kasih telah berkunjung ke Half Coffee</div>
        </div>
    </div>

    @if($order->stockTransaction && $order->stockTransaction->items->isNotEmpty())
        <div class="stockhc no-print">
            <div class="boldhc">Bahan Baku Terpotong Otomatis (WMS)</div>
            <div>
                @foreach($order->stockTransaction->items as $stItem)
                    @php
                        $fmtQty = (float)$stItem->quantity == (int)$stItem->quantity
                            ? number_format($stItem->quantity, 0, ',', '.')
                            : rtrim(rtrim(number_format($stItem->quantity, 6, ',', '.'), '0'), ',');
                    @endphp
                    <div class="pair">
                        <span>{{ $stItem->item->name ?? '-' }}</span>
                        <span class="boldhc">-{{ $fmtQty }} {{ $stItem->item->unit ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
