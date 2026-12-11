@extends('layouts.pos')

@section('title', 'Kasir POS')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-start">

    {{-- TENGAH: Katalog Menu (List Item / Thumbnails Tanpa Gambar) --}}
    <div class="lg:col-span-8 pos-card p-4 space-y-3.5 min-h-[calc(100vh-2rem)] flex flex-col">

        {{-- Bar Atas: View Toggle + Search + Outlet Info --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b" style="border-color:#efe4d8;">
            <div class="flex items-center gap-4">
                <button type="button" id="viewTabList" onclick="setViewMode('list')"
                        class="pb-1.5 text-xs font-bold cursor-pointer border-b-2 transition-colors"
                        style="border-color:transparent;color:#7d5245;">
                    List Item
                </button>
                <button type="button" id="viewTabGrid" onclick="setViewMode('grid')"
                        class="pb-1.5 text-xs font-bold cursor-pointer border-b-2 transition-colors"
                        style="border-color:#3e231c;color:#3e231c;">
                    Thumbnails
                </button>
            </div>

            <div class="flex-1 sm:max-w-sm">
                <input type="text" id="menuSearch" placeholder="Cari menu..." oninput="filterMenus()"
                       class="w-full rounded-lg px-3 py-1.5 text-xs focus:outline-none"
                       style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
            </div>

            <div class="text-right hidden xl:block">
                <div class="text-[11px] font-bold" style="color:#3e231c;">{{ $activeLocation->name }}</div>
                <div class="text-[10px]" style="color:#7d5245;">
                    {{ $todayOrderCount }} struk &bull; Rp {{ number_format($todaySales, 0, ',', '.') }}
                </div>
            </div>
        </div>

        {{-- Filter Kategori --}}
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                <button type="button" onclick="selectCategory('all')" data-cat="all"
                        class="cat-btn px-3 py-1 rounded-lg text-[11px] font-bold cursor-pointer shrink-0"
                        style="background:#3e231c;color:#ffffff;">
                    Semua
                </button>
                @foreach($categories as $cat)
                    <button type="button" onclick="selectCategory('{{ addslashes($cat) }}')" data-cat="{{ $cat }}"
                            class="cat-btn px-3 py-1 rounded-lg text-[11px] font-semibold cursor-pointer shrink-0"
                            style="background:#f8f3ed;color:#3e231c;border:1px solid #d9c4ab;">
                        {{ $cat }}
                    </button>
                @endforeach
            </div>
            <div class="text-[11px] xl:hidden" style="color:#633b30;">
                <strong>{{ $activeLocation->name }}</strong>
            </div>
        </div>

        {{-- Daftar Menu --}}
        @if($menus->isEmpty())
            <div class="flex-1 flex flex-col items-center justify-center py-14 text-center space-y-3">
                <div class="text-sm font-bold" style="color:#3e231c;">Belum ada menu POS terdaftar</div>
                <p class="text-xs max-w-md" style="color:#633b30;">
                    Tambahkan menu dan resep takaran bahan baku dari WMS agar kasir dapat mulai mencatat pesanan.
                </p>
                <a href="{{ route('pos.menus.index') }}"
                   class="px-4 py-2 rounded-lg text-xs font-bold"
                   style="background:#3e231c;color:#ffffff;text-decoration:none;">
                    Tambah Menu &amp; Resep
                </a>
            </div>
        @else
            {{-- Mode Thumbnails (Grid Tanpa Gambar Produk) --}}
            <div id="menuGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-2.5">
                @foreach($menus as $menu)
                    <button type="button"
                            onclick="{{ $menu['is_available'] ? 'addToCart(' . $menu['id'] . ')' : '' }}"
                            class="menu-item-el text-left p-3 rounded-xl transition-all flex flex-col justify-between {{ $menu['is_available'] ? 'cursor-pointer hover:shadow-sm active:scale-[0.98]' : 'opacity-55 cursor-not-allowed' }}"
                            data-name="{{ strtolower($menu['name']) }}"
                            data-category="{{ $menu['category'] }}"
                            style="background:{{ $menu['is_available'] ? '#fdfbf9' : '#faf5f0' }};border:1px solid {{ $menu['is_available'] ? '#d9c4ab' : '#e7d9c8' }};min-height:96px;">
                        <div>
                            <div class="flex items-center justify-between gap-1 mb-1">
                                <span class="text-[9.5px] font-bold uppercase tracking-wide" style="color:#7d5245;">
                                    {{ $menu['category'] }}
                                </span>
                                @if(!$menu['is_available'])
                                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded" style="background:#ffe4e6;color:#be123c;">
                                        Habis
                                    </span>
                                @endif
                            </div>
                            <div class="font-bold text-xs leading-snug line-clamp-2" style="color:#3e231c;">{{ $menu['name'] }}</div>
                            @if(!empty($menu['description']))
                                <div class="text-[10px] mt-0.5 line-clamp-1" style="color:#7d5245;">{{ $menu['description'] }}</div>
                            @endif
                        </div>

                        <div class="pt-2 mt-2 border-t flex items-center justify-between" style="border-color:#efe4d8;">
                            <span class="font-extrabold text-xs tabular-nums" style="color:#3e231c;">
                                Rp {{ number_format($menu['price'], 0, ',', '.') }}
                            </span>
                        </div>
                    </button>
                @endforeach
            </div>

            {{-- Mode List Item (Tabel Ringkas) --}}
            <div id="menuList" class="hidden overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr style="background:#f8f3ed;color:#3e231c;">
                            <th class="py-2.5 px-3 font-bold">Menu</th>
                            <th class="py-2.5 px-3 font-bold">Kategori</th>
                            <th class="py-2.5 px-3 font-bold text-right">Harga</th>
                            <th class="py-2.5 px-3 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color:#efe4d8;">
                        @foreach($menus as $menu)
                            <tr class="menu-item-el" data-name="{{ strtolower($menu['name']) }}" data-category="{{ $menu['category'] }}">
                                <td class="py-2.5 px-3 font-bold" style="color:#3e231c;">
                                    {{ $menu['name'] }}
                                    @if(!$menu['is_available'])
                                        <span class="ml-1.5 text-[10px] font-bold px-1.5 py-0.5 rounded" style="background:#ffe4e6;color:#be123c;">Habis</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3" style="color:#633b30;">{{ $menu['category'] }}</td>
                                <td class="py-2.5 px-3 text-right font-bold tabular-nums" style="color:#3e231c;">
                                    Rp {{ number_format($menu['price'], 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    @if($menu['is_available'])
                                        <button type="button" onclick="addToCart({{ $menu['id'] }})"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer"
                                                style="background:#3e231c;color:#ffffff;">+ Tambah</button>
                                    @else
                                        <span class="text-[11px]" style="color:#9b7062;">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- KANAN: Panel Order / Struk (Hold | Kode Order | + New) --}}
    <div class="lg:col-span-4 pos-card p-4 flex flex-col justify-between min-h-[calc(100vh-2rem)]">

        <div class="space-y-3 flex-1 flex flex-col">
            {{-- Top Order Controls --}}
            <div class="grid grid-cols-12 gap-1.5 pb-3 border-b" style="border-color:#efe4d8;">
                <button type="button" onclick="holdCurrentOrder()"
                        class="col-span-3 py-1.5 rounded-lg text-[11px] font-bold cursor-pointer"
                        style="background:#f8f3ed;color:#3e231c;border:1px solid #d9c4ab;">
                    Hold <span id="holdCountBadge"></span>
                </button>
                <div class="col-span-6 py-1.5 px-2 rounded-lg text-center text-[11px] font-bold truncate"
                     style="background:#3e231c;color:#d9c4ab;">
                    {{ $activeLocation->code }}
                </div>
                <button type="button" onclick="clearCart()"
                        class="col-span-3 py-1.5 rounded-lg text-[11px] font-bold cursor-pointer"
                        style="background:#f8f3ed;color:#3e231c;border:1px solid #d9c4ab;">
                    + New
                </button>
            </div>

            {{-- Held Orders Strip (muncul jika ada pesanan di-hold) --}}
            <div id="heldOrdersStrip" class="hidden space-y-1 pb-2 border-b" style="border-color:#efe4d8;"></div>

            {{-- Cart Rows --}}
            <div id="cartItems" class="flex-1 space-y-2 overflow-y-auto max-h-[320px] pr-0.5">
                <div class="py-10 text-center text-xs" style="color:#7d5245;">
                    Belum ada item dipilih.
                </div>
            </div>
        </div>

        {{-- Checkout Summary & Payment --}}
        <div class="pt-3 mt-3 border-t space-y-2.5" style="border-color:#efe4d8;">
            <div class="grid grid-cols-2 gap-2">
                <input type="text" id="customerName" placeholder="Nama pelanggan (opsional)"
                       class="rounded-lg px-2.5 py-1.5 text-xs focus:outline-none"
                       style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
                <input type="number" id="discountInput" min="0" value="0" placeholder="Diskon Rp" oninput="renderCartTotals()"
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
                <input type="number" id="cashReceivedInput" min="0" value="0" oninput="renderCartTotals()"
                       class="w-full rounded-lg px-3 py-1.5 text-xs font-bold tabular-nums focus:outline-none"
                       style="background:#fdfbf9;border:1px solid #d9c4ab;color:#3e231c;">
            </div>

            <div class="p-2.5 rounded-lg space-y-1 text-xs" style="background:#f8f3ed;border:1px solid #e5d5c3;">
                <div class="flex justify-between" style="color:#633b30;">
                    <span>Sub Total (<span id="itemCountText">0</span> item)</span>
                    <span id="subtotalText" class="font-semibold tabular-nums">Rp 0</span>
                </div>
                <div id="changeRow" class="flex justify-between font-bold" style="color:#047857;">
                    <span>Kembalian</span>
                    <span id="changeText" class="tabular-nums">Rp 0</span>
                </div>
            </div>

            <div id="checkoutError" class="hidden p-2 rounded-lg text-xs font-semibold" style="background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;"></div>

            <button type="button" id="checkoutBtn" onclick="submitCheckout()" disabled
                    class="w-full py-3 px-4 rounded-xl text-sm font-extrabold flex items-center justify-between cursor-pointer transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                    style="background:#3e231c;color:#ffffff;">
                <span>Total</span>
                <span id="totalText" class="tabular-nums">Rp 0</span>
            </button>
        </div>
    </div>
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

    function setViewMode(mode) {
        viewMode = mode;
        const grid = document.getElementById('menuGrid');
        const list = document.getElementById('menuList');
        const tabGrid = document.getElementById('viewTabGrid');
        const tabList = document.getElementById('viewTabList');
        if (!grid || !list) return;

        if (mode === 'list') {
            grid.classList.add('hidden');
            list.classList.remove('hidden');
            tabList.style.borderColor = '#3e231c';
            tabList.style.color = '#3e231c';
            tabGrid.style.borderColor = 'transparent';
            tabGrid.style.color = '#7d5245';
        } else {
            list.classList.add('hidden');
            grid.classList.remove('hidden');
            tabGrid.style.borderColor = '#3e231c';
            tabGrid.style.color = '#3e231c';
            tabList.style.borderColor = 'transparent';
            tabList.style.color = '#7d5245';
        }
    }

    function selectCategory(cat) {
        activeCategory = cat;
        document.querySelectorAll('.cat-btn').forEach(btn => {
            if (btn.dataset.cat === cat) {
                btn.style.background = '#3e231c';
                btn.style.color = '#ffffff';
                btn.style.border = 'none';
            } else {
                btn.style.background = '#f8f3ed';
                btn.style.color = '#3e231c';
                btn.style.border = '1px solid #d9c4ab';
            }
        });
        filterMenus();
    }

    function filterMenus() {
        const term = (document.getElementById('menuSearch').value || '').toLowerCase().trim();
        document.querySelectorAll('.menu-item-el').forEach(el => {
            const matchCat = activeCategory === 'all' || el.dataset.category === activeCategory;
            const matchName = !term || el.dataset.name.includes(term);
            if (el.tagName === 'TR') {
                el.style.display = (matchCat && matchName) ? 'table-row' : 'none';
            } else {
                el.style.display = (matchCat && matchName) ? 'flex' : 'none';
            }
        });
    }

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
                <span>Lanjutkan: ${h.label}</span>
                <span>${h.items.length} menu</span>
            </button>
        `).join('');
    }

    function setPaymentMethod(method) {
        paymentMethod = method;
        document.querySelectorAll('.pay-btn').forEach(btn => {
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

        document.getElementById('itemCountText').textContent = itemCount;
        document.getElementById('subtotalText').textContent = formatRp(subtotal);
        document.getElementById('totalText').textContent = formatRp(total);
        document.getElementById('changeText').textContent = formatRp(change);
        document.getElementById('checkoutBtn').disabled = cart.length === 0;
    }

    function renderCart() {
        const container = document.getElementById('cartItems');
        if (cart.length === 0) {
            container.innerHTML = `<div class="py-10 text-center text-xs" style="color:#7d5245;">Belum ada item dipilih.</div>`;
            renderCartTotals();
            return;
        }

        container.innerHTML = cart.map((item, idx) => `
            <div class="py-2 px-2.5 rounded-lg space-y-1.5" style="background:#fdfbf9;border:1px solid #efe4d8;">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold truncate" style="color:#3e231c;">${item.name}</div>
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

    renderHolds();
</script>
@endsection
