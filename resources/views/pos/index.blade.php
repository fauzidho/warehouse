@extends('layouts.pos')

@section('title', 'Kasir POS')

@section('content')

<style>
body,.pos-workspace{background:#f3e6d5;color:#3e231c}
.pos-workspace main{padding:0}
.booth{font:14px 'Plus Jakarta Sans',system-ui,sans-serif;display:grid;grid-template-columns:minmax(0,1fr) 374px;align-items:start;--pine:#48271d;--orange:#e4bf93}
.booth button{cursor:pointer;touch-action:manipulation}
.booth button:disabled{cursor:not-allowed}
.shop{min-width:0;padding:26px clamp(16px,2.3vw,42px)}
.shophead,.tools,.receipt-head,.cost,.quick{display:flex;justify-content:space-between;align-items:center;gap:10px}
.shophead h1{font:700 34px/1.15 Georgia,serif;letter-spacing:-1.4px;color:var(--pine);margin:5px 0}
.shophead small,.receipt-head small{font-size:10px;letter-spacing:1.6px;font-weight:800;color:#795a46;text-transform:uppercase}
.stats{text-align:right;font-size:12px;color:#735341}
.stats b{display:block;color:#573323;font-size:16px}
.tools{margin:22px 0 14px}
#menuSearch{flex:1;min-width:0;border-radius:13px;padding:13px 16px;background:white;border:1px solid #dcc3aa}
.booth :focus-visible{outline:3px solid #d39436;outline-offset:2px}
.modes{padding:4px;border-radius:12px;background:#e4cdb4;display:flex}
.modes button{border-radius:9px;padding:10px;font-size:12px;font-weight:700}
.modes [aria-pressed=true]{background:white;box-shadow:0 2px 5px #2221}
#cats{display:flex;overflow:auto;gap:8px;padding:4px 3px 14px;scrollbar-width:thin}
.cat-btn{white-space:nowrap;border:1px solid #deddd2;padding:11px 17px;border-radius:24px;font-weight:700;font-size:13px}
.cat-btn[aria-pressed=true],.booth .pay-btn[aria-pressed=true]{color:white!important;background:var(--pine)!important;border-color:var(--pine)!important}
#products{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,165px),1fr));gap:15px}
.product{position:relative;display:flex;flex-direction:column;background:white;border:1px solid #dec6af;border-radius:20px;padding:7px;box-shadow:0 4px 9px #38281606;text-align:left;transition:transform .18s}
.product:enabled:hover{transform:translateY(-3px);box-shadow:0 6px 16px #38211715}
.product:enabled:active{transform:scale(.97)}
.product:disabled{filter:grayscale(.75)}
.product.selected{box-shadow:0 0 0 2px var(--pine)}
.art{border-radius:14px;display:grid;place-items:center;width:100%;height:clamp(116px,10vw,155px);background:radial-gradient(ellipse at top left,#ffffff68,transparent),var(--paper);overflow:hidden}
.art svg{height:100%;max-height:clamp(116px,10vw,155px);width:100%;min-height:0}
.info{display:flex;flex:1;flex-direction:column;width:100%;padding:11px 6px 5px;gap:4px}
.info small{color:#785842;font-weight:600;font-size:11px}
.info strong{font-size:15px;line-height:1.32;overflow-wrap:anywhere}
.cost{margin-top:auto;padding-top:7px;color:var(--pine);font-weight:800}
.cost i{display:grid;place-items:center;background:var(--pine);color:white;border-radius:50%;width:33px;height:33px;font:22px system-ui}
.qty{position:absolute;top:14px;left:14px;background:var(--pine);color:white;border-radius:19px;padding:5px 10px;font-size:12px}
.qty:empty{display:none}
#products.rows{grid-template-columns:1fr;gap:8px}
.rows .product{flex-direction:row;align-items:center}
.rows .art{width:72px;height:72px}
.rows .info{display:grid;grid-template-columns:1fr auto;padding:4px 10px}
.rows .cost{grid-column:2;grid-row:1/3;padding:0}
#orderPanel{position:sticky;top:0;height:100dvh;display:flex;flex-direction:column;background:white;border-left:1px solid #e5e1d7;min-width:0}
.receipt-body{overflow:auto;flex:1;padding:21px 18px;scrollbar-width:thin}
.receipt-head{margin-bottom:18px}
.receipt-head h2{font-size:20px;font-weight:800;letter-spacing:-.6px}
#orderPanel input{min-width:0;width:100%;padding:10px;font-size:13px}
#orderPanel button{min-height:38px;border-radius:10px}
#orderPanel .pay-btn{min-height:43px;font-size:13px}
#cartItems{max-height:none;overflow:visible}
#cartItems button{width:35px;font-size:17px}
#cartItems input{padding:6px;font-size:11px}
#cartItems .truncate{white-space:normal;overflow-wrap:anywhere}
#orderPanel .quick{padding:14px 17px;background:#fff;border-top:1px dashed #cec6b4}
#orderPanel #checkoutBtn,.jump{background:var(--pine);color:white;font-size:16px;padding:16px;border-radius:15px}
#totalText{color:#f6e1c8}
.jump,.backshop{display:none}
.blank{grid-column:1/-1;padding:42px 12px;text-align:center;color:#706758;font-size:14px}
.blank b{display:block;font:700 22px Georgia;color:var(--pine);margin:12px}
.blank a{display:inline-block;background:var(--pine);color:white;border-radius:12px;padding:13px 18px;margin:18px}
@media(min-width:1200px) and (max-width:1399px){.pos-rail{width:188px;min-width:188px;padding-inline:9px}.pos-rail .rail-btn{font-size:12px;gap:8px}}
@media(max-width:960px){
.booth{display:block}.shop{padding:18px 14px 96px}.stats{font-size:10px}.stats b{font-size:13px}
#orderPanel{display:none;position:fixed;inset:0;z-index:60}
.booth.review #orderPanel{display:flex}.booth.review .jump{display:none}
.jump{display:flex;justify-content:space-between;position:fixed;bottom:12px;left:12px;right:12px;z-index:40;box-shadow:0 4px 18px #0003;font-weight:700}
.backshop{display:block;color:var(--pine);font-weight:700}
}
@media(max-width:520px){#products{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.shophead h1{font-size:26px}.info strong,.cost{font-size:13px}.modes button{padding:10px 6px}.cost{gap:4px}.cost i{width:27px;height:27px}.rows .art{width:48px;height:54px}}
 .booth .shophead{background:linear-gradient(115deg,#321b15,#724532);padding:20px;border-radius:19px;flex-wrap:wrap}
.hcActions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;order:3}
.hcActions>*{background:#f6dec0;color:#40251c!important;border-radius:11px;padding:11px 14px;font-size:13px;font-weight:700;text-decoration:none}
.hcActions>*:hover{background:#fff5e8}
.hcActions .manage{color:#ffead2!important;background:#ffffff12;border:1px solid #ffffff50}
.shophead h1,.shophead .stats b{color:#fff7eb}
.shophead small,.shophead .stats{color:#ecd3b7}
.booth .product,#orderPanel,#menuSearch{background:#fffaf3}
.booth .art{background:linear-gradient(140deg,#faead6,var(--paper))}
.booth .cat-btn:not([aria-pressed=true]){background:#fff7ec!important;border-color:#d9bfa4!important;color:#513121!important}
#orderPanel .quick{background:#f6e9da}
#orderPanel #checkoutBtn{background:linear-gradient(110deg,#3e231c,#71442e)}
.booth :focus-visible{outline:3px solid #af784e;outline-offset:2px}
</style>

<div class="booth">
<section class="shop">
    <div class="shophead"><div><small>{{ $activeLocation->name }}</small><h1>Pilih menu</h1></div>
    <div class="hcActions">
    <a class="manage" href="{{ route('pos.menus.index') }}">Menu &amp; Resep</a>
    @if(in_array(auth()->user()->role, ['admin_utama','admin'], true))
    <a href="{{ route('pos.menus.index', ['create'=>1]) }}">＋ Tambah Menu</a>
    @endif
    </div>
    <div class="stats">Hari ini · {{ $todayOrderCount }} struk<b>Rp {{ number_format($todaySales, 0, ',', '.') }}</b></div></div>
    <div class="tools"><input type="search" id="menuSearch" placeholder="Cari menu…" aria-label="Cari menu" oninput="filterMenus()">
    <div class="modes"><button aria-pressed="true" onclick="setViewMode('grid')">Kartu</button><button aria-pressed="false" onclick="setViewMode('list')">Daftar</button></div></div>
    <div id="cats"></div><div id="products"></div>
</section>
<button class="jump" onclick="review(true)"><span id="cartJump">Pesanan</span><span id="jumpSum"></span></button>
<section id="orderPanel">
<div class="receipt-body">
<div class="receipt-head"><div><small>Half Coffee · {{ $activeLocation->code }}</small><h2>Pesanan saat ini</h2></div><button class="backshop" onclick="review(false)">← Menu</button></div>
        <div class="space-y-3 flex-1 flex flex-col">

        {{-- Top Order Controls --}}
        <div class="grid grid-cols-12 gap-1.5 pb-3 border-b" style="border-color:#efe4d8;">
            <button type="button" onclick="holdCurrentOrder()"
                    class="col-span-3 py-1.5 rounded-lg text-[11px] font-bold cursor-pointer"
                    style="background:#f8f3ed;color:#3e231c;border:1px solid #d9c4ab;">
                Tunda <span id="holdCountBadge"></span>
            </button>
            <div class="col-span-6 py-1.5 px-2 rounded-lg text-center text-[11px] font-bold truncate"
                 style="background:#3e231c;color:#d9c4ab;">
                {{ $activeLocation->code }}
            </div>
            <button type="button" onclick="clearCart()"
                    class="col-span-3 py-1.5 rounded-lg text-[11px] font-bold cursor-pointer"
                    style="background:#f8f3ed;color:#3e231c;border:1px solid #d9c4ab;">
                + Baru
            </button>
        </div>

        {{-- Held Orders Strip (muncul jika ada pesanan di-hold) --}}
        <div id="heldOrdersStrip" class="hidden space-y-1 pb-2 border-b" style="border-color:#efe4d8;"></div>

        {{-- Cart Rows --}}
        <div id="cartItems" class="flex-1 space-y-2 overflow-y-auto max-h-[320px] pr-0.5">
            <div class="py-10 text-center text-xs" style="color:#7d5245;">
                Pilih menu untuk menambah pesanan.
            </div>
        </div>
    </div>

    {{-- Checkout Summary & Payment --}}
    <div class="pt-3 mt-3 border-t space-y-2.5" style="border-color:#efe4d8;">
        <div class="grid grid-cols-2 gap-2"><small>Pelanggan</small><small>Diskon (Rp)</small>
            <input type="text" id="customerName" placeholder="Nama pelanggan (opsional)"
                   class="rounded-lg px-2.5 py-1.5 text-xs focus:outline-none"
                   style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
            <input type="number" aria-label="Diskon rupiah" id="discountInput" min="0" value="0" placeholder="Diskon Rp" oninput="renderCartTotals()"
                   class="rounded-lg px-2.5 py-1.5 text-xs tabular-nums focus:outline-none"
                   style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
        </div>

        <div>
            <input type="text" id="orderNotesInput" maxlength="500" placeholder="Catatan pesanan (cth: Takeaway, meja 2, pisah es)..."
                   class="w-full rounded-lg px-2.5 py-1.5 text-xs focus:outline-none"
                   style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
        </div>

        <div class="grid grid-cols-3 gap-1.5">
            <button type="button" onclick="setPaymentMethod('cash')" data-pay="cash"
                    class="pay-btn py-1.5 rounded-lg text-xs font-bold cursor-pointer"
                    style="background:#3e231c;color:#ffffff;">Tunai</button>
            <button type="button" onclick="setPaymentMethod('qris')" data-pay="qris"
                    class="pay-btn py-1.5 rounded-lg text-xs font-semibold cursor-pointer"
                    style="background:#f8f3ed;color:#3e231c;border:1px solid #d9c4ab;">QRIS</button>
            <button type="button" onclick="setPaymentMethod('debit')" data-pay="debit"
                    class="pay-btn py-1.5 rounded-lg text-xs font-semibold cursor-pointer"
                    style="background:#f8f3ed;color:#3e231c;border:1px solid #d9c4ab;">Debit</button>
        </div>

        <div id="cashSection" class="space-y-1.5">
            <div class="flex items-center justify-between text-[11px]">
                <span class="font-bold" style="color:#3e231c;">Uang Diterima</span>
                <div class="flex gap-1">
                    <button type="button" onclick="setExactCash()" class="px-2 py-0.5 rounded font-bold cursor-pointer" style="background:#f8f3ed;color:#3e231c;">Pas</button>
                    <button type="button" onclick="setCashAmount(50000)" class="px-2 py-0.5 rounded font-bold cursor-pointer" style="background:#f8f3ed;color:#3e231c;">50rb</button>
                    <button type="button" onclick="setCashAmount(100000)" class="px-2 py-0.5 rounded font-bold cursor-pointer" style="background:#f8f3ed;color:#3e231c;">100rb</button>
                </div>
            </div>
            <input type="number" aria-label="Uang diterima" id="cashReceivedInput" min="0" value="0" oninput="renderCartTotals()"
                   class="w-full rounded-lg px-3 py-1.5 text-xs font-bold tabular-nums focus:outline-none"
                   style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
        </div>

        <div class="p-2.5 rounded-lg space-y-1 text-xs" style="background:#f8f3ed;border:1px solid #e5d5c3;">
            <div class="flex justify-between" style="color:#633b30;">
                <span>Sub Total (<span id="itemCountText">0</span> item)</span>
                <span id="subtotalText" class="font-semibold tabular-nums">Rp 0</span>
            </div>
            <div id="changeRow" class="flex justify-between font-bold" style="color:#794425;">
                <span>Kembalian</span>
                <span id="changeText" class="tabular-nums">Rp 0</span>
            </div>
        </div>

        <div id="checkoutError" class="hidden p-2 rounded-lg text-xs font-semibold" style="background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;"></div>

    </div></div><div class="quick">
        <button type="button" id="checkoutBtn" onclick="submitCheckout()" disabled
                class="w-full py-3 px-4 rounded-xl text-sm font-extrabold flex items-center justify-between cursor-pointer transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                >
            <span>Bayar</span>
            <span id="totalText" class="tabular-nums">Rp 0</span>
        </button>
    </div>
</section>

</div>

<script>
    const menusMap = @json($menus->keyBy('id'));
    const holdKey = 'halfkopi_pos_holds_{{ $activeLocation->id }}';
    let cart = [];
    let activeCategory = 'all';
    let paymentMethod = 'cash';
    let viewMode = 'grid';

    function formatRp(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    const byId = id => document.getElementById(id);
    function safe(value) {
        const span=document.createElement('span');
        span.textContent=String(value);
        return span.innerHTML.replaceAll('"','&quot;');
    }
    function review(open) {
        document.querySelector('.booth').classList.toggle('review',open);
        if(open) document.querySelector('.receipt-body').scrollTop=0;
    }
    function cup(menu) {
        const n=menu.name.toLowerCase();
        const [paper,base,top]=/matcha|pandan|green/.test(n)?['#ebd5ba','#ebedc6','#537539']:
            /berry|stroberi|red velvet|leci/.test(n)?['#f4d7cf','#ffe3d8','#cd5564']:
            /lemon|tea|teh|jeruk/.test(n)?['#f7e6ac','#ffcf57','#b85b18']:
            /americano|cold brew|espresso|hitam/.test(n)?['#ead0b2','#8b451e','#281812']:
            /cokelat|choco|mocha/.test(n)?['#e6c7ba','#aa6946','#452218']:
            /vanil|caramel/.test(n)?['#f6dfad','#ffeac6','#bb6b2b']:['#ead5bc','#f6deb1','#79401f'];
        const id='drink'+menu.id;
        const food=/roti|snack|makanan|pastry|croissant|toast|cookie|food/i.test(menu.category+' '+n);
        const hot=/hot|panas|cappuccino|espresso/.test(n);
        const svg=food?`<ellipse cx="90" cy="88" rx="69" ry="30" fill="#fffdf4"/><g transform="rotate(-12 90 80)" stroke="#a95520" stroke-width="2"><path fill="#e39842" d="M30 98Q35 42 88 42T150 98Q146 106 134 96Q90 68 45 97Z"/><path fill="#f8bc57" d="M48 64Q50 41 77 41L82 82L59 91ZM131 64Q130 41 103 41L98 82L121 91Z"/><path fill="#eca044" d="M65 42Q90 29 115 42L104 83Q90 90 76 83Z"/></g>`:
        hot?`<ellipse cx="87" cy="105" rx="64" ry="15" fill="#fffdf2"/><path d="M126 59Q164 52 146 80L123 86" fill="none" stroke="#fffdf2" stroke-width="9"/><path d="M39 51Q42 110 84 108Q126 110 129 51Z" fill="#fffdf2"/><ellipse cx="84" cy="51" rx="45" ry="18" fill="${top}" stroke="white" stroke-width="5"/><path d="M85 62Q45 42 71 43Q81 43 85 50Q96 37 109 45Q118 51 85 62" fill="#fff1d4"/>`:
        `<path d="M69 48L61 6" stroke="#3e231c" stroke-width="6"/><path d="M52 31H128L119 119Q90 131 61 119Z" fill="url(#${id})" stroke="#fff9" stroke-width="3"/>
        <path d="M55 49Q72 49 78 75T90 53Q98 34 106 69T123 48L119 93Q90 112 61 94Z" fill="${base}" opacity=".45"/>
        <ellipse cx="90" cy="31" rx="38" ry="8" fill="${top}" stroke="#fff9" stroke-width="3"/>
        <g fill="#fffae866" stroke="#fff8"><rect x="62" y="26" width="18" height="17" rx="4" transform="rotate(-19 71 34)"/><rect x="87" y="24" width="17" height="14" rx="4" transform="rotate(20 95 30)"/><rect x="103" y="37" width="17" height="16" rx="4" transform="rotate(-23 111 45)"/></g>
        <path d="M60 42L67 110" stroke="white" stroke-width="5" opacity=".42"/><circle cx="90" cy="78" r="19" fill="#48271d"/><text x="90" y="83" text-anchor="middle" font-family="Georgia" font-size="15" font-weight="bold" fill="#fff4d6">HC</text>`;
        return `<span class="art" style="--paper:${paper}" aria-hidden="true"><svg viewBox="0 0 180 140" preserveAspectRatio="xMidYMid meet"><defs><linearGradient id="${id}" x2="0" y2="1"><stop stop-color="${top}"/><stop offset=".86" stop-color="${base}"/></linearGradient></defs><ellipse cx="97" cy="121" rx="45" ry="7" fill="#56240021"/>${svg}</svg></span>`;
    }
    function setViewMode(mode){
        viewMode=mode;
        byId('products').classList.toggle('rows',mode==='list');
        document.querySelectorAll('.modes button').forEach((b,i)=>b.setAttribute('aria-pressed',i===0?mode==='grid':mode==='list'));
    }
    function updateBadges(){
        document.querySelectorAll('.product').forEach(btn=>{
            const count=cart.find(c=>c.pos_menu_id===Number(btn.dataset.id))?.quantity||0;
            btn.querySelector('.qty').textContent=count?count+'×':'';
            btn.classList.toggle('selected',count>0);
        });
    }
    function filterMenus(){
        const term=byId('menuSearch').value.trim().toLowerCase();
        const box=byId('products');
        box.replaceChildren();
        const all=Object.values(menusMap);
        for(const m of all){
            if((activeCategory!=='all' && m.category!==activeCategory)||!m.name.toLowerCase().includes(term))continue;
            const b=document.createElement('button');
            b.className='product'; b.dataset.id=m.id; b.disabled=!m.is_available;
            b.onclick=()=>addToCart(m.id);
            b.title=m.description||m.name;
            b.innerHTML=cup(m)+'<span class="qty"></span><span class="info"><small>'+safe(m.category)+(m.is_available?' · Tersedia':'')+'</small><strong>'+safe(m.name)+'</strong><span class="cost">'+formatRp(m.price)+(m.is_available?'<i aria-label="Tersedia">+</i>':'<b>Habis</b>')+'</span></span>';
            box.append(b);
        }
        if(!box.childElementCount)box.innerHTML=all.length?'<div class="blank">Menu tidak ditemukan. Coba kata lain.</div>':'<div class="blank"><b>Siapkan menu booth</b>Belum ada menu aktif. Hubungi admin utama.</div>';
        updateBadges();
    }
    for(const m of Object.values(menusMap))m.category=({'Kopi':'Coffee','Nonkopi':'Non-Coffee','Non Kopi':'Non-Coffee','Non-Kopi':'Non-Coffee','Teh':'Tea'})[m.category]||m.category;
    for (const cat of new Set(['all','Coffee','Non-Coffee','Tea','Pastry','Snack',...Object.values(menusMap).map(m=>m.category)])){
        const b=document.createElement('button');
        b.className='cat-btn';b.textContent=cat==='all'?'Semua':cat;
        b.setAttribute('aria-pressed',cat==='all');
        b.onclick=()=>{activeCategory=cat;document.querySelectorAll('.cat-btn').forEach(c=>c.setAttribute('aria-pressed',c===b));filterMenus()};
        byId('cats').append(b);
    }
    filterMenus();
    function addToCart(menuId) {
        const menu = menusMap[menuId];
        if (!menu || !menu.is_available) return;

        const existing = cart.find(c => c.pos_menu_id === menuId);
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                pos_menu_id: menu.id,
                name: menu.name,
                price: Number(menu.price),
                quantity: 1,
                notes: ''
            });
        }
        renderCart();
    }

    function updateQty(index, delta) {
        cart[index].quantity += delta;
        if (cart[index].quantity <= 0) {
            cart.splice(index, 1);
        }
        renderCart();
    }

    function updateItemNotes(index, value) {
        if (cart[index]) {
            cart[index].notes = value;
        }
    }

    function clearCart() {
        cart = [];
        document.getElementById('discountInput').value = 0;
        document.getElementById('cashReceivedInput').value = 0;
        document.getElementById('customerName').value = '';
        document.getElementById('orderNotesInput').value = '';
        document.getElementById('checkoutError').classList.add('hidden');
        renderCart();
    }

    function getHolds() {
        try { return JSON.parse(localStorage.getItem(holdKey) || '[]'); } catch { return []; }
    }

    function saveHolds(holds) {
        try { localStorage.setItem(holdKey, JSON.stringify(holds)); } catch {}
        renderHolds();
    }

    function holdCurrentOrder() {
        if (cart.length === 0) return;
        const holds = getHolds();
        holds.push({
            label: document.getElementById('customerName').value || ('Hold #' + (holds.length + 1)),
            notes: document.getElementById('orderNotesInput').value || '',
            items: cart
        });
        saveHolds(holds);
        clearCart();
    }

    function resumeHold(idx) {
        const holds = getHolds();
        const picked = holds.splice(idx, 1)[0];
        if (!picked) return;
        cart = picked.items || [];
        document.getElementById('customerName').value = picked.label.startsWith('Hold #') ? '' : picked.label;
        document.getElementById('orderNotesInput').value = picked.notes || '';
        saveHolds(holds);
        renderCart();
    }

    function renderHolds() {
        const holds = getHolds();
        const badge = document.getElementById('holdCountBadge');
        const strip = document.getElementById('heldOrdersStrip');
        badge.textContent = holds.length > 0 ? `(${holds.length})` : '';

        if (holds.length === 0) {
            strip.classList.add('hidden');
            strip.innerHTML = '';
            return;
        }

        strip.classList.remove('hidden');
        strip.innerHTML = holds.map((h, i) => `
            <button type="button" onclick="resumeHold(${i})"
                    class="w-full text-left px-2.5 py-1 rounded-lg text-[11px] font-semibold flex justify-between items-center cursor-pointer"
                    style="background:#fef3c7;color:#92400e;">
                <span>Lanjutkan: ${safe(h.label)}</span>
                <span>${h.items.length} menu</span>
            </button>
        `).join('');
    }

    function setPaymentMethod(method) {
        paymentMethod = method;
        document.querySelectorAll('.pay-btn').forEach(btn => {
            btn.setAttribute('aria-pressed',btn.dataset.pay === method);
            if (btn.dataset.pay === method) {
                btn.style.background = '#3e231c';
                btn.style.color = '#ffffff';
                btn.style.border = 'none';
            } else {
                btn.style.background = '#f8f3ed';
                btn.style.color = '#3e231c';
                btn.style.border = '1px solid #d9c4ab';
            }
        });
        const isCash = method === 'cash';
        document.getElementById('cashSection').style.display = isCash ? 'block' : 'none';
        document.getElementById('changeRow').style.display = isCash ? 'flex' : 'none';
        renderCartTotals();
    }

    function getCartTotals() {
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const itemCount = cart.reduce((sum, item) => sum + item.quantity, 0);
        const discount = Math.min(subtotal, Math.max(0, parseFloat(document.getElementById('discountInput').value) || 0));
        const total = Math.max(0, subtotal - discount);
        return { subtotal, discount, total, itemCount };
    }

    function setExactCash() {
        document.getElementById('cashReceivedInput').value = getCartTotals().total;
        renderCartTotals();
    }

    function setCashAmount(amount) {
        document.getElementById('cashReceivedInput').value = amount;
        renderCartTotals();
    }

    function renderCartTotals() {
        const { subtotal, total, itemCount } = getCartTotals();
        const cash = parseFloat(document.getElementById('cashReceivedInput').value) || 0;
        const change = paymentMethod === 'cash' ? Math.max(0, cash - total) : 0;

        updateBadges();
        byId('cartJump').textContent='Pesanan · '+itemCount+' item';
        byId('jumpSum').textContent=formatRp(total)+' →';
        document.getElementById('itemCountText').textContent = itemCount;
        document.getElementById('subtotalText').textContent = formatRp(subtotal);
        document.getElementById('totalText').textContent = formatRp(total);
        document.getElementById('changeText').textContent = formatRp(change);
        document.getElementById('checkoutBtn').disabled = cart.length === 0;
    }

    function renderCart() {
        const container = document.getElementById('cartItems');
        if (cart.length === 0) {
            container.innerHTML = `<div class="py-10 text-center text-xs" style="color:#7d5245;">Pilih menu untuk menambah pesanan.</div>`;
            renderCartTotals();
            return;
        }

        container.innerHTML = cart.map((item, idx) => `
            <div class="py-2 px-2.5 rounded-lg space-y-1.5" style="background:#fdfbf9;border:1px solid #efe4d8;">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold truncate" style="color:#3e231c;">${safe(item.name)}</div>
                        <div class="text-[11px] tabular-nums" style="color:#633b30;">${formatRp(item.price)}</div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" onclick="updateQty(${idx}, -1)" class="w-6 h-6 rounded font-bold text-xs cursor-pointer" style="background:#efe4d8;color:#3e231c;">-</button>
                        <span class="w-6 text-center text-xs font-extrabold tabular-nums">${item.quantity}</span>
                        <button type="button" onclick="updateQty(${idx}, 1)" class="w-6 h-6 rounded font-bold text-xs cursor-pointer" style="background:#3e231c;color:#ffffff;">+</button>
                    </div>
                    <div class="w-20 text-right text-xs font-extrabold tabular-nums shrink-0" style="color:#3e231c;">
                        ${formatRp(item.price * item.quantity)}
                    </div>
                </div>
                <input type="text" maxlength="255"
                       value="${String(item.notes || '').replace(/"/g, '&quot;')}"
                       oninput="updateItemNotes(${idx}, this.value)"
                       placeholder="Catatan item (less sugar, no ice, extra shot)..."
                       class="w-full rounded px-2 py-1 text-[11px] focus:outline-none"
                       style="background:#ffffff;border:1px solid #e7d9c8;color:#3e231c;">
            </div>
        `).join('');

        if (paymentMethod === 'cash' && (parseFloat(document.getElementById('cashReceivedInput').value) || 0) === 0) {
            setExactCash();
        } else {
            renderCartTotals();
        }
    }

    async function submitCheckout() {
        if (cart.length === 0) return;

        const btn = document.getElementById('checkoutBtn');
        const errBox = document.getElementById('checkoutError');
        errBox.classList.add('hidden');
        btn.disabled = true;

        const { discount } = getCartTotals();

        try {
            const res = await fetch('{{ route("pos.checkout") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    items: cart.map(c => ({ pos_menu_id: c.pos_menu_id, quantity: c.quantity, notes: c.notes || null })),
                    payment_method: paymentMethod,
                    discount: discount,
                    cash_received: parseFloat(document.getElementById('cashReceivedInput').value) || 0,
                    customer_name: document.getElementById('customerName').value || null,
                    notes: document.getElementById('orderNotesInput').value.trim() || null
                })
            });

            const json = await res.json();
            if (!res.ok || !json.success) {
                errBox.textContent = json.message || 'Gagal memproses pesanan.';
                errBox.classList.remove('hidden');
                btn.disabled = false;
                return;
            }

            window.location.href = json.receipt_url;
        } catch (err) {
            errBox.textContent = 'Terjadi kesalahan koneksi ke server.';
            errBox.classList.remove('hidden');
            btn.disabled = false;
        }
    }

    document.querySelectorAll('.hcActions a').forEach(a=>a.addEventListener('click',e=>{
        if(cart.length && !confirm('Keranjang belum disimpan. Tinggalkan halaman? Pilih Batal untuk menyimpan pesanan terlebih dahulu.'))e.preventDefault();
    }));
    renderHolds();
    setPaymentMethod('cash');
</script>

@endsection
