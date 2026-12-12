@extends('layouts.pos')
@section('title','Menu & Resep')
@section('content')
@php
$admin = in_array(auth()->user()->role, ['admin_utama','admin'], true);
$balances = \App\Models\Item::where('location_id', $activeLocation->id)
->get(['name','current_stock'])->keyBy(fn($i) => strtolower(trim($i->name)));
$configPos = [
'admin'=>$admin, 'location'=>$activeLocation->name,
'create'=>request()->boolean('create'),
'store'=>$admin ? route('pos.menus.store') : '',
'items'=>$admin ? $wmsItems->values() : [],
'old'=>$admin && $errors->any() ? old() : null,
'menus'=>$menus->map(function($menu) use ($balances,$admin) {
$needed = [];
foreach ($menu->ingredients as $line) {
$key = strtolower(trim($line->item_name));
$needed[$key] = ($needed[$key] ?? 0) + (float)$line->quantity;
}
$available = true;
foreach ($needed as $key=>$quantity) {
if (!$balances->has($key) || (float)$balances[$key]->current_stock < round($quantity,2)) {
$available = false;
break;
}
}
return [
'id'=>$menu->id, 'name'=>$menu->name, 'price'=>$menu->price,
'category'=>$menu->category, 'description'=>$menu->description,
'ingredients'=>$menu->ingredients->values(), 'is_active'=>$menu->is_active,
'available'=>$available,'url'=>$admin ? route('pos.menus.update',$menu) : '',
];
})->values()
];
@endphp

<style>
#hcAdmin,#hcEdit{font:14px/1.5 'Plus Jakarta Sans',system-ui,sans-serif;color:#40251c;--edge:#e5d4bf;--dark:#48271d}
#hcAdmin * ,#hcEdit *{box-sizing:border-box}
#hcAdmin{padding:clamp(10px,2vw,28px);max-width:1360px;margin:auto}
#hcAdmin .hcBar,#hcEdit .hcBar,.hcRow{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#hcAdmin header{background:linear-gradient(110deg,#321b15,#74472f);color:#fff4e1;padding:24px;border-radius:20px}
#hcAdmin h1,#hcEdit h2{font: bold 28px Georgia,serif;margin:5px 0;color:inherit}
#hcAdmin small,#hcEdit small{display:block;font-size:12px}
#hcAdmin header small{color:#eed0ad}
#hcAdmin button,#hcEdit button,.hcNew{cursor:pointer;border:1px solid var(--edge,#ebd2b3);padding:10px 15px;font-size:13px;font-weight:700;border-radius:11px;background:#fffaf3;color:#492518}
#hcAdmin header button,.hcNew{background:#f3dabb!important;color:#3e231c!important;white-space:nowrap}
#hcAdmin button:hover,#hcEdit button:hover,.hcNew:hover{filter:brightness(.94)}
#hcAdmin .hcFind{margin:18px 0;display:flex;flex-wrap:wrap;gap:10px}
#hcAdmin :is(input,select),#hcEdit :is(input,select,textarea){background:#fffaf5!important;color:#43291d!important;border:1px solid #d8c2aa!important;padding:11px!important;border-radius:10px!important;font:14px system-ui;width:100%;min-width:0}
#hcAdmin .hcFind input{flex:2 1 200px}#hcAdmin .hcFind select{flex:1 1 150px}
.hcRow{background:#fffcf7;padding:18px;margin:10px 0;border:1px solid #e7d7c6;border-radius:16px}
.hcRow>div:first-child{flex:1 1 245px;overflow-wrap:anywhere}
.hcRow strong{display:block;font-size:16px}.hcRow small,#hcEdit small{color:#775945;margin-top:4px}
.hcRow span{padding:5px 11px;border-radius:20px;background:#eee0cd;font-weight:700;font-size:12px}
.hcRow span.low{background:#f9dfcf;color:#90391e}
#hcAdmin .remove,#hcEdit .remove{color:#9a3823}
#hcEdit{background:#fffaf3;border:none;padding:24px;width:min(590px,95vw);max-height:92dvh;overflow:auto;margin:auto;border-radius:21px;box-shadow:0 25px 85px #24110c42}
#hcEdit:not([open]){display:none}#hcEdit::backdrop{background:#29150fc2}
#hcEdit label{display:block;font-size:13px;font-weight:700;margin-top:14px}
#hcEdit label>*{display:block;margin-top:5px}
#hcEdit .pair{display:grid;grid-template-columns:1fr 1fr;gap:12px}
#hcEdit .mix{display:grid;grid-template-columns:minmax(0,1fr) 100px 40px;gap:7px;margin:10px 0}
#hcEdit .mix button{padding:0}#hcEdit .save{background:#48271d;color:#fff5e6}
#hcEdit footer{border-top:1px solid #e5d4bf;margin-top:20px;padding-top:15px}
#hcEdit [hidden],#hcAdmin [hidden]{display:none!important}
@media(max-width:500px){#hcEdit{padding:15px}#hcEdit .mix{grid-template-columns:minmax(0,1fr) 72px 32px}#hcEdit .pair{grid-template-columns:1fr}}
</style>

<section id="hcAdmin">
<header class="hcBar"><div><small>HALF COFFEE &nbsp; / &nbsp; <span id="hcLocation"></span></small><h1>Menu &amp; Resep</h1><small>Katalog bersama · Ketersediaan mengikuti stok lokasi ini</small></div><button id="hcAdd" hidden>＋ Tambah Menu</button></header>
<div class="hcFind"><input type="search" id="hcQuery" placeholder="Cari menu atau bahan…" aria-label="Cari menu"><select id="hcCat" aria-label="Kategori"></select><select id="hcState" aria-label="Status"><option value="">Semua status</option><option>Tersedia</option><option>Habis</option><option>Nonaktif</option></select></div>
<div class="hcBar"><b id="hcCount" role="status"></b><a id="hcBack" href="{{ route('pos.index') }}">← Kembali ke kasir</a></div>
<div id="hcList"></div>
</section>
<dialog id="hcEdit" aria-labelledby="hcHeading">
<form id="hcForm" method="post">

@csrf

<input type="hidden" name="_method" id="hcVerb"><input type="hidden" name="url">

<div class="hcBar"><h2 id="hcHeading">Tambah Menu</h2><button type="button" data-close aria-label="Tutup">×</button></div>
<small>Perubahan menu berlaku untuk semua outlet.</small>
<label>Nama menu<input name="name" required maxlength="255" placeholder="Contoh: Vanilla Latte"></label>
<div class="pair"><label>Kategori<select name="category" required></select></label><label>Harga jual (Rp)<input name="price" type="number" min="0" max="9999999999" step="0.01" required placeholder="22000"></label></div>
<label>Deskripsi (opsional)<input name="description" maxlength="255"></label>
<label>Status penjualan<select name="is_active"><option value="1">Aktif · Ikuti ketersediaan stok</option><option value="0">Nonaktif · Sembunyikan dari kasir</option></select></label>
<div class="hcBar" style="margin-top:22px"><b>Resep per porsi</b><button type="button" id="hcMore">＋ Bahan</button></div>
<small>Masukkan jumlah sesuai satuan bahan. Tanpa resep, penjualan tidak memotong stok.</small>
<div id="hcMix"></div>
<footer class="hcBar"><button type="button" data-close>Batal</button><button type="submit" class="save">Simpan menu</button></footer>
</form>
</dialog>
<form id="hcDelete" method="post" hidden>
@csrf
<input type="hidden" name="_method" value="DELETE"></form>
<script>
(()=>{
const cfg={{ Illuminate\Support\Js::from($configPos) }};
const $=id=>document.getElementById('hc'+id), form=$('Form'), dialog=$('Edit'), field=k=>form.elements.namedItem(k);
const categories=['Coffee','Non-Coffee','Tea','Pastry','Snack'];
const category=c=>({'Kopi':'Coffee','Nonkopi':'Non-Coffee','Non Kopi':'Non-Coffee','Non-Kopi':'Non-Coffee','Teh':'Tea'})[c]||c;
const status=m=>!Number(m.is_active)?'Nonaktif':m.available?'Tersedia':'Habis';
const rupiah=new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0});
function el(tag,text,cls=''){const n=document.createElement(tag);n.textContent=text;n.className=cls;return n}
function button(label,fn,cls){const b=el('button',label,cls);b.type='button';b.onclick=fn;return b}
$('Location').textContent=cfg.location;
$('Add').hidden=!cfg.admin;
$('Cat').add(new Option('Semua kategori',''));
for(const c of new Set([...categories,...cfg.menus.map(m=>category(m.category))]))$('Cat').add(new Option(c,c));
function draw(){
 const q=$('Query').value.trim().toLowerCase(), list=$('List');list.replaceChildren();
 for(const m of cfg.menus){
  const recipe=m.ingredients.map(i=>i.item_name+' · '+Number(i.quantity)+' '+i.unit).join('   /   ');
  if(!(m.name+' '+recipe).toLowerCase().includes(q)||($('Cat').value&&$('Cat').value!==category(m.category))||($('State').value&&$('State').value!==status(m)))continue;
  const row=el('article','','hcRow'),info=el('div','');
  info.append(el('small',category(m.category)),el('strong',m.name),el('small',recipe||'Tanpa resep'));
  if(m.description)info.append(el('small',m.description));
  row.append(info,el('b',rupiah.format(m.price)),el('span',status(m),status(m)==='Habis'?'low':''));
  if(cfg.admin)row.append(button('Edit',()=>edit(m)),button('Hapus',()=>{
   if(!confirm('Hapus '+m.name+' dari seluruh outlet?'))return;
   $('Delete').action=m.url;$('Delete').submit();
  },'remove'));
  list.append(row);
 }
 $('Count').textContent=list.children.length+' menu';
 if(!list.children.length)list.append(el('p','Belum ada menu yang sesuai.'));
}
let seq=0,editing=null;
function addLine(i={}){
 const row=el('div','','mix'),sel=el('select',''),qty=el('input',''),unit=el('input',''),prefix='ingredients['+(seq++)+']';
 sel.name=prefix+'[item_name]';sel.required=true;sel.setAttribute('aria-label','Nama bahan dan satuan');
 sel.add(new Option('Pilih bahan',''));
 const options=[...cfg.items];
 if(i.item_name&&!options.some(x=>x.name===i.item_name&&x.unit===i.unit))options.push({name:i.item_name,unit:i.unit});
 for(const x of options){const o=new Option(x.name+' ('+x.unit+')',x.name);o.dataset.unit=x.unit;sel.add(o);if(x.name===i.item_name&&x.unit===i.unit)o.selected=true}
 unit.type='hidden';unit.name=prefix+'[unit]';
 sel.onchange=()=>{unit.value=sel.selectedOptions[0]?.dataset.unit||''};sel.onchange();
 qty.type='number';qty.name=prefix+'[quantity]';qty.required=true;qty.min=qty.step='0.01';qty.max='9999999999';qty.placeholder='Jumlah';qty.value=i.quantity??'';qty.setAttribute('aria-label','Jumlah per porsi');
 row.append(sel,qty,button('×',()=>row.remove(),'remove'),unit);$('Mix').append(row);
}
function edit(m=null,preset=null){
 if(!cfg.admin)return;
 editing=m;form.reset();seq=0;$('Mix').replaceChildren();
 const v=preset||m||{};form.action=m?m.url:cfg.store;field('url').value=form.action;$('Verb').value=m?'PUT':'POST';
 $('Heading').textContent=m?'Edit Menu':'Tambah Menu';
 for(const k of ['name','description','price'])field(k).value=v[k]??'';
 const c=category(v.category||'Coffee');field('category').replaceChildren();
 for(const k of new Set([...categories,c]))field('category').add(new Option(k,k));
 field('category').value=c;field('is_active').value=Number(v.is_active??1)?'1':'0';
 Object.values(v.ingredients||[]).forEach(addLine);
 dialog.showModal();field('name').focus();
}
form.onsubmit=e=>{
 const seen=new Set();
 for(const s of $('Mix').querySelectorAll('select')){
  const key=s.value.trim().toLowerCase();
  if(seen.has(key)){e.preventDefault();alert('Gabungkan bahan yang sama ke satu baris.');s.focus();return}
  seen.add(key);
 }

};
$('More').onclick=()=>addLine();$('Add').onclick=()=>edit();
dialog.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>dialog.close());
for(const k of ['Query','Cat','State'])$(k).oninput=draw;
draw();
if(cfg.admin&&cfg.old){const m=cfg.menus.find(x=>x.url===cfg.old.url);if(m||cfg.old.url===cfg.store)edit(m,cfg.old)}
else if(cfg.create)edit();

})();
</script>

@endsection
