@extends('layouts.pos')
@section('title','Riwayat pesanan')
@section('content')
<style>
.hch{max-width:1260px;margin:clamp(4px,2vw,28px) auto;color:#40231b;font:14px/1.55 "Plus Jakarta Sans",system-ui,sans-serif}
.hch *{box-sizing:border-box}
.hch header,.hch article,.hch form,.hch footer,.hch .linehc{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.hch header{background:radial-gradient(circle at 86% 135%,transparent 115px,#ffdbab20 116px,transparent 117px,transparent 139px,#ffdbab20 140px,transparent 141px),linear-gradient(115deg,#301911,#77472f);padding:28px;color:#fff9ed;border-radius:21px;justify-content:space-between}
.hch h1{font:bold clamp(27px,3vw,38px) Georgia;margin:7px 0 0}
.hch small,.hch label,.hch summary{font-size:12px;font-weight:600}
.hch header small{letter-spacing:2px;color:#edc89d}
.hch .btnhc{padding:12px 18px;border-radius:12px;background:#47251b;color:white;font:bold 13px/20px system-ui;text-decoration:none;cursor:pointer;border:0;display:inline-block}
.hch header .btnhc{background:#f5dbb8;color:#40231b}
.hch .btnhc:hover{filter:brightness(1.18)}
.hch form{align-items:end;margin:22px 0 26px}
.hch label{flex:1 1 155px;min-width:0}
.hch label:first-child{flex:3 1 250px}
.hch input,.hch select{display:block;background:#fffbf5;color:#47251b;margin-top:7px;border:1px solid #d9bea3;width:100%;height:44px;padding:0 13px;border-radius:11px;font:14px system-ui}
.hch a{text-decoration:underline;text-underline-offset:3px;color:inherit}
.hch form a{line-height:44px}
.hch article{background:#fffcf7;border:1px solid #e7d2bd;border-radius:17px;padding:21px;margin:12px 0;gap:20px;box-shadow:0 5px 14px #5d392306;overflow-wrap:anywhere}
.hch article:hover{border-color:#c29b77}
.hch .identityhc,.hch .dishhc{flex:1 1 180px;min-width:0}
.hch .dishhc{flex-grow:1.4}
.hch .totalhc{text-align:right}
.hch strong{font-weight:750;font-size:16px}
.hch .totalhc strong{display:block;font-size:20px;font-variant-numeric:tabular-nums}
.hch .methodhc{background:#eee0ce;padding:4px 11px;border-radius:20px;font:bold 11px system-ui;letter-spacing:1px}
.hch .methodhc[data-pay=qris]{color:#345748;background:#dfede3}
.hch .subhc,.hch footer{color:#795844;font-size:13px}
.hch footer{width:100%;border-top:1px dashed #dfc9b2;padding-top:13px;justify-content:space-between}
.hch .linehc{justify-content:space-between}
.hch .markhc{width:44px;height:50px;background:#f4e7d6;border-radius:13px;display:grid;place-items:center}
@media(max-width:780px){.hch article{gap:12px;padding:16px}.hch .dishhc{flex-basis:100%}.hch .totalhc{text-align:left;margin-right:auto}.hch header{padding:20px}}
</style>
<div class="hch">
<header><div><small>HALF COFFEE &nbsp; / &nbsp; POS</small><h1>Riwayat pesanan</h1></div>
<a class="btnhc" href="{{ route('pos.index') }}">＋ Pesanan baru</a></header>
<form method="get" action="{{ route('pos.orders.index') }}">
<label>Cari transaksi<input type="search" name="search" placeholder="Nomor struk atau nama pelanggan" value="{{ request('search') }}"></label>
<label>Tanggal<input name="date" type="date" value="{{ request('date') }}"></label>
@if(auth()->user()->isAdmin())
<label>Lokasi<select name="location_id"><option value="all">Semua lokasi</option>
@foreach($locations as $loc)
<option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
@endforeach
</select></label>
@endif
<button type="submit" class="btnhc">Terapkan</button><a href="{{ route('pos.orders.index') }}">Reset</a>
</form>
<div class="linehc"><strong>{{ $orders->total() }} transaksi</strong><span class="subhc">Terbaru dahulu</span></div>
@forelse($orders as $order)
<article>
<div class="markhc"><svg width="23" height="26" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 23V3l4 2 4-2 4 2 4-2v20l-4-2-4 2-4-2zM8 10h8M8 14h8M8 17h4"/></svg></div>
<div class="identityhc"><strong>{{ $order->order_code }}</strong><div class="subhc">{{ $order->ordered_at->translatedFormat('d M Y, H:i') }}</div></div>
<div class="dishhc">
@foreach($order->items as $it)
<div><b>{{ $it->quantity }} × {{ $it->menu_name }}</b>
@if($it->notes)
<span class="subhc">({{ $it->notes }})</span>
@endif
</div>
@endforeach
@if($order->customer_name)
<div class="subhc">Pelanggan · {{ $order->customer_name }}</div>
@endif
@if($order->notes)
<div class="subhc">Catatan · {{ $order->notes }}</div>
@endif
</div>
<div class="totalhc"><span class="methodhc" data-pay="{{ strtolower($order->payment_method) }}">{{ strtoupper($order->payment_method) }}</span><strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong></div>
<a class="btnhc" href="{{ route('pos.orders.show', $order) }}">Lihat struk →</a>
<footer><span>{{ $order->locationModel->name ?? '-' }} &nbsp; · &nbsp; Kasir {{ $order->user->name ?? '-' }}</span>
@if($order->stockTransaction)
<a href="{{ route('stock-out.show', $order->stockTransaction) }}">Mutasi WMS · {{ $order->stockTransaction->transaction_code }} ↗</a>
@endif
</footer></article>
@empty
<article>Transaksi tidak ditemukan. Coba ubah filter pencarian.</article>
@endforelse
{{ $orders->links() }}
</div>
@endsection
