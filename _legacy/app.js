"use strict";
/* =====================================================================
   Toko Kelontong Mba Wiji - frontend terhubung ke API PHP + MySQL
   1 Data & util · 2 State · 3 UI umum · 4 Katalog · 5 Keranjang & checkout
   6 Pesanan & pelacakan pelanggan · 7 Admin · 8 Router · 9 Event · 10 Init
   Semua tombol memakai atribut data-act (lihat ACTIONS di bagian 9).
   Data produk, pesanan, stok, dan akun admin disimpan di database (lihat api/index.php).
   Di browser hanya tersimpan: isi keranjang dan kode pesanan milik perangkat ini.
   ===================================================================== */

/* ---------- 1. DATA & UTIL ---------- */
const ST={menunggu_konfirmasi:"Menunggu konfirmasi",diproses:"Diproses",siap:"Siap",selesai:"Selesai",dibatalkan:"Dibatalkan"};
const NEXT={menunggu_konfirmasi:["diproses","dibatalkan"],diproses:["siap","dibatalkan"],siap:["selesai","dibatalkan"],selesai:[],dibatalkan:[]};
const VIEWS=["beranda","pesanan","lacak","keunggulan","kontak","admin"];
const API="api/index.php";

const $=s=>document.querySelector(s);
const $$=s=>[...document.querySelectorAll(s)];
const rp=n=>"Rp"+Number(n).toLocaleString("id-ID");
const esc=s=>String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const fmt=t=>new Date(t).toLocaleString("id-ID",{dateStyle:"medium",timeStyle:"short"});
const lsGet=(k,d)=>{try{const v=localStorage.getItem(k);return v===null?d:JSON.parse(v)}catch(e){return d}};
const lsSet=(k,v)=>{try{localStorage.setItem(k,JSON.stringify(v))}catch(e){}};
// atribut tombol: data-act (nama aksi) + data-v / data-v2 (parameter)
const A=(act,v,v2)=>`data-act="${act}"${v!==undefined?` data-v="${esc(v)}"`:""}${v2!==undefined?` data-v2="${esc(v2)}"`:""}`;
const byId=id=>P.find(x=>x.id==id);
const avail=x=>x.a&&x.s>0;
const stLabel=o=>o.status==="siap"?(o.met==="antar"?"Sedang dikirim":"Siap diambil"):ST[o.status];
const waLink=n=>{let d=String(n||"").replace(/\D/g,"");if(d.startsWith("0"))d="62"+d.slice(1);return d?"https://wa.me/"+d:""};

/* ---------- 2. STATE ---------- */
let P=[],CATS=[];                 // produk & kategori dari server
let loaded=false;                 // produk sudah dimuat?
let cart=lsGet("mw_cart",{});     // {idProduk: jumlah} (hanya di browser)
let orders=[];                    // daftar pesanan (khusus admin)
let mine=[];                      // pesanan milik perangkat ini
const known={};                   // cache pesanan menurut kode, dipakai struk & detail
let repRows=[];                   // baris laporan yang sedang tampil
let filterCat="Semua";
let admin=false,csrf="",adminUser="";
let STORE={name:"Toko Kelontong Mba Wiji",address:"",phone:"",whatsapp:"",hours:""};
let currentView="beranda";
const saveCart=()=>lsSet("mw_cart",cart);
const mineCodes=()=>lsGet("mw_mine",[]);
const remember=l=>{l.forEach(o=>{known[o.no]=o});return l};
const unseen=()=>orders.filter(o=>!o.seen).length;

/* ---------- 2b. KOMUNIKASI DENGAN SERVER ---------- */
async function api(r,{body,qs=""}={}){
 const opt={method:body!==undefined?"POST":"GET",credentials:"same-origin",headers:{}};
 if(body!==undefined){opt.headers["Content-Type"]="application/json";opt.body=JSON.stringify(body);if(csrf)opt.headers["X-CSRF-Token"]=csrf}
 let res,text;
 try{res=await fetch(API+"?r="+encodeURIComponent(r)+qs,opt);text=await res.text()}
 catch(e){throw new Error("Tidak dapat terhubung ke server. Periksa koneksi internet.")}
 let data;
 try{data=JSON.parse(text)}catch(e){
  // Hosting gratis (InfinityFree) kadang mengirim halaman tantangan keamanan; memuat ulang halaman memperbaruinya.
  if(/slowAES|__test|document\.cookie/.test(text)){
   let t=0;try{t=+sessionStorage.getItem("mw_rl")||0}catch(x){}
   if(Date.now()-t>15000){try{sessionStorage.setItem("mw_rl",String(Date.now()))}catch(x){}location.reload();return new Promise(()=>{})}
   throw new Error("Pemeriksaan keamanan hosting belum selesai. Muat ulang halaman (Ctrl+F5).")}
  throw new Error("Server memberi respons yang tidak terduga. Coba lagi nanti.")}
 if(!res.ok)throw Object.assign(new Error(data.error||"Terjadi kesalahan."),{status:res.status});
 return data}
async function loadProducts(){
 const d=await api("products");P=d.products;CATS=d.categories;Object.assign(STORE,d.store||{});loaded=true;
 Object.keys(cart).forEach(id=>{if(!byId(id))delete cart[id]});saveCart()}
async function loadAdmin(){const d=await api("admin/orders");orders=remember(d.orders)}
function upd(o){remember([o]);const i=orders.findIndex(x=>x.no===o.no);if(i>=0)orders[i]=o;else orders.unshift(o)}
function adminErr(e){ // sesi admin habis -> kembali ke beranda
 if(e&&e.status===401){admin=false;csrf="";orders=[];badge();if(currentView==="admin")location.hash="#beranda";toast("Sesi admin berakhir, silakan masuk lagi.");return true}
 return false}

/* ---------- 3. UI UMUM ---------- */
function toast(t){const el=$("#toast");el.textContent=t;el.classList.add("on");clearTimeout(toast.t);toast.t=setTimeout(()=>el.classList.remove("on"),2600)}
function openModal(html){const m=$("#modal");m.innerHTML=html;$("#ov").classList.add("on");m.classList.add("on");const f=m.querySelector("input,select,textarea");if(f)f.focus()}
function closeModal(){$("#modal").classList.remove("on");$("#ov").classList.remove("on");
 if(!admin&&location.hash==="#admin")location.hash="#beranda"} // batal login -> kembali ke beranda
function drawer(on){$("#drawer").classList.toggle("on",on);$("#ov").classList.toggle("on",on||$("#modal").classList.contains("on"));
 $("#drawer").setAttribute("aria-hidden",String(!on));if(on)$("#drawer [data-act=cart-close]").focus()}
// notifikasi loading (kucing berjalan). try/finally memastikan layar tidak pernah macet.
let loadingCount=0;
function withLoading(msg,fn,ms=300){loadingCount++;$("#ldTxt").textContent=msg;$("#loader").hidden=false;
 setTimeout(async()=>{try{if(fn)await fn()}catch(err){console.error(err);toast(err&&err.message?err.message:"Terjadi kesalahan, silakan coba lagi.")}
  finally{if(--loadingCount<=0){loadingCount=0;$("#loader").hidden=true}}},ms)}
function badge(){const n=unseen(),b=$("#nb");b.hidden=!(admin&&n);b.textContent=n;document.title=(admin&&n?"("+n+") ":"")+STORE.name}
function renderStoreInfo(){
 const set=(id,txt)=>{const el=$(id);if(el)el.textContent=txt};
 set("#k-alamat",STORE.address||"Belum diatur oleh toko");
 set("#k-jam",STORE.hours||"Belum diatur oleh toko");
 const wa=$("#k-wa");if(wa){const l=waLink(STORE.whatsapp);wa.innerHTML=l?`<a href="${esc(l)}" target="_blank" rel="noopener">${esc(STORE.whatsapp)}</a>`:"Belum diatur oleh toko"}
 set("#f-alamat",STORE.address||"Alamat toko belum diatur");
 set("#f-kontak",STORE.phone||STORE.whatsapp||"Kontak toko belum diatur")}

/* ---------- 4. KATALOG ---------- */
function renderChips(){$("#chips").innerHTML=["Semua",...CATS.map(c=>c.n)].map(c=>`<button class="chip" aria-pressed="${c===filterCat}" ${A("filter",c)}>${esc(c)}</button>`).join("")}
function renderCats(){$("#cats").innerHTML=CATS.map(c=>`<button class="tile" ${A("tile",c.n)}><span>${c.i||"🛒"}</span><b>${esc(c.n)}</b><small>${P.filter(x=>x.c===c.n).length} produk</small></button>`).join("")}
function card(x){const ok=avail(x),low=x.a&&x.s>0&&x.s<=x.t;
 const st=!x.a?'<span class="out">Tidak tersedia</span>':x.s===0?'<span class="out">Stok habis</span>':low?`<span class="low">Sisa ${x.s}</span>`:`<small>Stok ${x.s}</small>`;
 const pic=x.img?`<img src="${esc(x.img)}" alt="${esc(x.n)}">`:`<span aria-hidden="true">${x.e}</span>`;
 return `<article class="card${ok?"":" off"}"><div class="thumb">${pic}${low?'<em class="rib">Stok menipis</em>':""}</div><div class="b"><small>${esc(x.c)}</small><h3><button class="lnk" ${A("det",x.id)}>${esc(x.n)}</button></h3><span class="price">${rp(x.p)}</span><div class="foot">${st}<button class="btn" ${A("add",x.id)} ${ok?"":"disabled"}>${ok?"Tambah ke Keranjang":x.a?"Stok Habis":"Tidak Tersedia"}</button></div></div></article>`}
function renderGrid(){
 if(!loaded){$("#feat").innerHTML="";$("#grid").innerHTML='<div class="empty">Memuat produk…</div>';return}
 $("#feat").innerHTML=P.filter(x=>x.f).map(card).join("");
 const q=$("#q").value.trim().toLowerCase(),so=$("#sort").value;
 const l=P.filter(x=>(filterCat==="Semua"||x.c===filterCat)&&x.n.toLowerCase().includes(q));
 l.sort((a,b)=>so==="murah"?a.p-b.p:so==="mahal"?b.p-a.p:a.n.localeCompare(b.n,"id"));
 $("#grid").innerHTML=l.length?l.map(card).join(""):`<div class="empty">Produk “${esc($("#q").value)}” tidak ditemukan. Coba kata kunci lain atau pilih kategori Semua.</div>`}
function showProd(id){const x=byId(id),ok=avail(x);if(!x)return;
 const pic=x.img?`<img src="${esc(x.img)}" alt="${esc(x.n)}" style="display:block;margin:0 auto;max-width:100%;max-height:200px;border-radius:12px">`:`<div style="font-size:4.5rem;text-align:center">${x.e}</div>`;
 openModal(`${pic}<small>${esc(x.c)}</small><h2 id="mt">${esc(x.n)}</h2><p class="price" style="font-size:1.3rem">${rp(x.p)}</p><p class="sub" style="margin:0 0 16px">${!x.a?"Sedang tidak tersedia":x.s?"Stok tersedia: "+x.s:"Stok habis"}</p><div class="acts"><button class="btn" ${A("add",x.id)} ${ok?"":"disabled"}>Tambah ke keranjang</button><button class="btn ghost" ${A("close")}>Tutup</button></div>`)}

/* ---------- 5. KERANJANG & CHECKOUT ---------- */
function setQty(id,q){const x=byId(id);if(!x)return;
 if(q<=0||x.s<=0)delete cart[id];
 else if(q>x.s){cart[id]=x.s;toast("Stok "+x.n+" hanya "+x.s)}
 else cart[id]=q;
 renderCart()}
function renderCart(){
 const ids=Object.keys(cart).filter(id=>byId(id));let tot=0,n=0,bad=false;
 $("#items").innerHTML=ids.length?ids.map(id=>{const x=byId(id),q=cart[id],ng=!avail(x)||q>x.s;bad=bad||ng;tot+=x.p*q;n+=q;
  return `<div class="it"><div class="e">${x.e}</div><div><b>${esc(x.n)}</b><br><small>${rp(x.p)} · subtotal ${rp(x.p*q)}</small>${ng?'<br><small class="err">Tidak tersedia atau stok berubah</small>':""}
  <div class="qty"><button ${A("dec",id)} aria-label="Kurangi">−</button><span>${q}</span><button ${A("inc",id)} aria-label="Tambah">+</button></div></div>
  <button class="rm" ${A("rm",id)}>Hapus</button></div>`}).join(""):'<div class="empty" style="margin-top:24px">Keranjang masih kosong. Pilih produk dari katalog.</div>';
 $("#total").textContent=rp(tot);$("#cnt").textContent=n;$("#toCheckout").disabled=!ids.length||bad;saveCart()}

function openCheckout(){drawer(false);
 openModal(`<h2 id="mt">Data pemesanan</h2>
 <div class="note">Total dan stok diperiksa ulang oleh toko saat pesanan dibuat. Pembayaran dilakukan di toko atau saat barang diterima.</div>
 <form class="f" id="cf" novalidate>
  <label>Nama penerima<input name="nama" autocomplete="name"><span class="err" data-e="nama"></span></label>
  <label>Nomor telepon<input name="tel" inputmode="tel" autocomplete="tel"><span class="err" data-e="tel"></span></label>
  <label>Gmail (untuk struk &amp; riwayat pesanan)<input name="email" type="email" inputmode="email" autocomplete="email" placeholder="nama@gmail.com"><span class="err" data-e="email"></span></label>
  <label>Metode pemenuhan<select name="met"><option value="ambil">Ambil di toko</option><option value="antar">Diantar</option></select></label>
  <label id="alWrap" hidden>Alamat pengantaran<textarea name="al" rows="2"></textarea><span class="err" data-e="al"></span></label>
  <label>Pembayaran<select name="bay"><option value="bayar_di_toko">Bayar di toko</option><option value="cod">Bayar di tempat (COD)</option></select></label>
  <label>Catatan (opsional)<textarea name="cat" rows="2"></textarea></label>
  <div class="acts" style="margin:0"><button type="button" class="btn ghost" ${A("close")}>Batal</button><button class="btn" style="flex:1">Buat pesanan</button></div>
 </form>`);
 const f=$("#cf"),el=f.elements;
 el.met.onchange=()=>{$("#alWrap").hidden=el.met.value!=="antar"};
 f.onsubmit=e=>{e.preventDefault();const er={};
  if(el.nama.value.trim().length<3)er.nama="Isi nama minimal 3 huruf.";
  if(!/^(\+62|0)\d{8,13}$/.test(el.tel.value.replace(/[\s-]/g,"")))er.tel="Isi nomor telepon yang valid, mis. 081234567890.";
  if(!/^[a-z0-9._%+-]+@gmail\.com$/i.test(el.email.value.trim()))er.email="Isi alamat Gmail yang valid, mis. nama@gmail.com.";
  if(el.met.value==="antar"&&el.al.value.trim().length<8)er.al="Isi alamat pengantaran dengan lengkap.";
  f.querySelectorAll("[data-e]").forEach(s=>s.textContent=er[s.dataset.e]||"");
  if(Object.keys(er).length)return;
  withLoading("Memproses pesanan…",()=>placeOrder(el),150)}}

async function placeOrder(el){
 const body={nama:el.nama.value.trim(),tel:el.tel.value.trim(),email:el.email.value.trim().toLowerCase(),met:el.met.value,
  al:el.al.value.trim(),bay:el.bay.value,cat:el.cat.value.trim(),items:Object.keys(cart).map(id=>({id:+id,q:cart[id]}))};
 let o;
 try{o=await api("order",{body})}
 catch(err){ // mis. stok berubah: segarkan data lalu beri tahu pelanggan
  closeModal();try{await loadProducts()}catch(e){}
  renderCart();renderGrid();renderCats();toast(err.message);return}
 remember([o]);lsSet("mw_mine",[o.no,...mineCodes().filter(c=>c!==o.no)].slice(0,50));
 cart={};renderCart();
 try{await loadProducts()}catch(e){}
 renderGrid();renderCats();
 openModal(`<h2 id="mt">Pesanan diterima</h2><p class="sub" style="margin:4px 0">Kode pesanan Anda</p><div class="codebox">${esc(o.no)}</div><p class="sub" style="margin:0 0 12px">Simpan kode ini untuk melacak pesanan. Status awal: Menunggu konfirmasi. Struk dan riwayat pesanan dapat dikirim ke ${esc(o.email)}.</p>
 ${o.items.map(i=>`<div class="row2"><span>${esc(i.n)} × ${i.q}</span><span>${rp(i.p*i.q)}</span></div>`).join("")}
 <div class="tot" style="margin-top:12px"><span>Total</span><span>${rp(o.total)}</span></div>
 <div class="acts"><button class="btn" ${A("track",o.no)}>Lacak pesanan</button><button class="btn ghost" ${A("receipt",o.no)}>Lihat struk</button><button class="btn ghost" ${A("close")}>Tutup</button></div>`)}

/* ---------- 6. PESANAN SAYA & PELACAKAN ---------- */
const EMPTY_MINE='<div class="empty">Belum ada pesanan di perangkat ini. Pesanan dari perangkat lain bisa dilihat lewat menu Lacak dengan kode pesanannya.</div>';
async function renderMine(){
 const box=$("#mine"),codes=mineCodes();
 if(!codes.length){mine=[];box.innerHTML=EMPTY_MINE;return}
 box.innerHTML='<div class="empty">Memuat pesanan…</div>';
 try{mine=remember((await api("mine",{body:{codes}})).orders)}catch(e){box.innerHTML=`<div class="empty">${esc(e.message)}</div>`;return}
 const mail=(mine.find(o=>o.email)||{}).email||"";
 box.innerHTML=mine.length?(mail?`<p><button class="btn ghost" ${A("mail-history",mail)}>Kirim riwayat ke Gmail (${esc(mail)})</button></p>`:"")+mine.map(o=>`<article class="oc"><div class="oc-h"><div><small>Kode pesanan</small><b class="code">${esc(o.no)}</b></div><span class="bd ${o.status}">${stLabel(o)}</span></div>
 <p class="oc-i">${o.items.map(i=>esc(i.n)+" × "+i.q).join(", ")}</p>
 <div class="oc-f"><span>${fmt(o.t)} · <b>${rp(o.total)}</b></span><span class="acts" style="margin:0"><button class="btn ghost" ${A("copy",o.no)}>Salin kode</button><button class="btn ghost" ${A("receipt",o.no)}>Struk</button><button class="btn" ${A("track",o.no)}>Lacak</button></span></div></article>`).join(""):EMPTY_MINE}
function copyCode(no){const ok=()=>toast("Kode pesanan disalin"),fail=()=>toast("Salin manual: "+no);
 try{navigator.clipboard.writeText(no).then(ok,fail)}catch(e){fail()}}
function goTrack(no){$("#trkno").value=no;
 if(location.hash==="#lacak")withLoading("Mencari pesanan…",renderTrack,150);else location.hash="#lacak"}
async function renderTrack(){const key=$("#trkno").value.trim().toUpperCase(),box=$("#trkres");
 if(!key){box.innerHTML='<div class="empty">Masukkan kode pesanan untuk melihat status dan perjalanan pesanan Anda.</div>';return}
 let o;
 try{o=remember([await api("track",{qs:"&no="+encodeURIComponent(key)})])[0]}
 catch(e){box.innerHTML=`<div class="empty">${e.status===404?"Kode pesanan tidak ditemukan. Periksa kembali kodenya.":esc(e.message)}</div>`;return}
 const idx={menunggu_konfirmasi:0,diproses:1,siap:2,selesai:3}[o.status],cancelled=o.status==="dibatalkan";
 const steps=["Pesanan diterima","Diproses",o.met==="antar"?"Dalam pengiriman":"Siap diambil","Selesai"];
 const trk=o.track||[],last=trk.filter(x=>x.loc).pop(),dest=o.met==="antar"?o.al:STORE.address,enc=encodeURIComponent;
 let map='<p class="note">Alamat toko belum diatur oleh admin, jadi peta belum bisa ditampilkan.</p>';
 if(dest){const route=o.met==="antar"&&last;
  const emb=route?`saddr=${enc(last.loc)}&daddr=${enc(dest)}`:`q=${enc(dest)}`;
  const dir=`https://www.google.com/maps/dir/?api=1${route?"&origin="+enc(last.loc):""}&destination=${enc(dest)}`;
  map=`<iframe class="map" title="Peta tujuan" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?${emb}&output=embed"></iframe><p class="sub" style="margin:10px 0">${esc(dest)}</p><a class="btn" href="${dir}" target="_blank" rel="noopener">Buka petunjuk arah</a>`}
 box.innerHTML=`<div class="panel"><div class="oc-h"><div><small>Kode pesanan</small><b class="code">${esc(o.no)}</b></div><span class="bd ${o.status}">${stLabel(o)}</span></div>
 ${cancelled?'<p class="note" style="border-color:var(--danger)">Pesanan ini dibatalkan.</p>':`<ol class="steps" style="margin-top:20px">${steps.map((s,i)=>`<li class="${i<idx?"done":i===idx?"now":""}"><i>${i<idx?"✓":i+1}</i>${s}</li>`).join("")}</ol>`}</div>
 <div class="trk-grid"><div class="panel"><h3>Perjalanan pesanan</h3>${timeline(o)}</div>
 <div class="panel"><h3>${o.met==="antar"?"Tujuan pengantaran":"Lokasi toko untuk ambil pesanan"}</h3>${map}</div></div>`}
const timeline=o=>`<ul class="tl">${(o.track||[]).slice().reverse().map(x=>`<li><b>${esc(x.text)}</b>${x.loc?`<small>📍 ${esc(x.loc)}</small>`:""}<small>${fmt(x.t)}</small></li>`).join("")}</ul>`;

/* ---------- 7. ADMIN ---------- */
function openLogin(){
 openModal(`<h2 id="mt">Masuk admin</h2>
 <div class="note">Masukkan username dan kata sandi admin. Belum punya akun? Buat sekali lewat <b>setup_admin.php</b> (lihat petunjuk di README).</div>
 <form class="f" id="lf"><label>Username<input name="un" autocomplete="username"></label>
 <label>Kata sandi<input type="password" name="pw" autocomplete="current-password"></label>
 <label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="show" style="width:auto;min-height:0"> Tampilkan kata sandi</label>
 <span class="err" id="le"></span>
 <div class="acts" style="margin:0"><button class="btn" style="flex:1">Masuk</button><button type="button" class="btn ghost" ${A("close")}>Batal</button></div></form>`);
 const f=$("#lf"),el=f.elements,err=m=>{$("#le").textContent=m};
 el.show.onchange=()=>{el.pw.type=el.show.checked?"text":"password"};
 f.onsubmit=e=>{e.preventDefault();
  if(!el.un.value.trim()||!el.pw.value){err("Isi username dan kata sandi.");return}
  withLoading("Memeriksa akun…",async()=>{
   try{const d=await api("login",{body:{un:el.un.value.trim(),pw:el.pw.value}});
    admin=true;csrf=d.csrf;adminUser=d.user;closeModal();await route();toast("Selamat datang, Admin")}
   catch(x){err(x.message)}},200)}}
async function logout(){try{await api("logout",{body:{}})}catch(e){}
 admin=false;csrf="";adminUser="";orders=[];badge();location.hash="#beranda"}

function renderAdmin(){
 const wait=orders.filter(o=>o.status==="menunggu_konfirmasi").length,omzet=orders.filter(o=>o.status==="selesai").reduce((a,o)=>a+o.total,0);
 $("#stats").innerHTML=[["Pesanan baru",unseen(),unseen()],["Menunggu konfirmasi",wait,wait],["Total pesanan",orders.length],["Omzet (selesai)",rp(omzet)],["Produk tersedia",P.filter(avail).length+" / "+P.length],["Kategori",CATS.length]].map(([l,v,hot])=>`<div class="stat${hot?" hot":""}"><b>${v}</b><span>${l}</span></div>`).join("");
 const fs=$("#fst").value,qq=$("#osr").value.trim().toLowerCase();
 const l=orders.filter(o=>(!fs||o.status===fs)&&(!qq||(o.no+" "+o.nama+" "+o.tel+" "+(o.email||"")).toLowerCase().includes(qq)));
 $("#ordb").innerHTML=l.length?l.map(o=>`<tr><td><b>${esc(o.no)}</b>${o.seen?"":'<span class="tg">Baru</span>'}</td><td>${fmt(o.t)}</td><td>${esc(o.nama)}</td><td>${rp(o.total)}</td><td><span class="bd ${o.status}">${stLabel(o)}</span></td><td><button class="btn ghost" ${A("ord",o.no)} style="min-height:34px;padding:0 14px">Detail</button></td></tr>`).join(""):'<tr><td colspan="6" style="text-align:center;color:var(--mute);padding:28px">Belum ada pesanan yang cocok.</td></tr>';
 const low=P.filter(x=>x.s<=x.t||!x.a);
 $("#lowl").innerHTML=low.length?low.map(x=>`<div class="row2"><span>${x.e} ${esc(x.n)}</span><span class="${x.a&&x.s?"low":"out"}">${!x.a?"Nonaktif":x.s?"Sisa "+x.s:"Habis"}</span></div>`).join(""):'<p class="sub">Semua produk tersedia dengan stok aman.</p>';
 renderStock();badge()}
function renderStock(){$("#stk").innerHTML=P.map(x=>`<tr><td>${x.e} ${esc(x.n)}</td><td>${esc(x.c)}</td><td>${rp(x.p)}</td><td><input class="sin" type="number" min="0" value="${x.s}" data-stk="${x.id}" aria-label="Stok ${esc(x.n)}"></td><td><label class="sw"><input type="checkbox" data-av="${x.id}" ${x.a?"checked":""} aria-label="Tersedia: ${esc(x.n)}"><span></span>${x.a?"Tersedia":"Nonaktif"}</label></td></tr>`).join("")}
function afterProductChange(){renderGrid();renderCats();renderCart();renderAdmin()}
function fillStoreForm(){$("#sadr").value=STORE.address||"";$("#sphone").value=STORE.phone||"";$("#swa").value=STORE.whatsapp||"";$("#shours").value=STORE.hours||""}

function showOrder(no){const o=known[no];if(!o)return;
 if(admin&&!o.seen){o.seen=true;api("admin/seen",{body:{no}}).catch(()=>{});renderAdmin()}
 const final=!NEXT[o.status].length;
 openModal(`<h2 id="mt">${esc(o.no)}</h2><p><span class="bd ${o.status}">${stLabel(o)}</span> <small>${fmt(o.t)}</small></p>
 <div class="row2"><span>Penerima</span><span>${esc(o.nama)} · ${esc(o.tel)}</span></div>
 <div class="row2"><span>Pemenuhan</span><span>${o.met==="antar"?"Diantar: "+esc(o.al):"Ambil di toko"}</span></div>
 <div class="row2"><span>Gmail</span><span>${esc(o.email||"-")}</span></div>
 <div class="row2"><span>Pembayaran</span><span>${esc(o.bay)}</span></div>${o.cat?`<div class="row2"><span>Catatan</span><span>${esc(o.cat)}</span></div>`:""}
 <h3 style="font-size:1.05rem;margin:16px 0 4px">Item</h3>${o.items.map(i=>`<div class="row2"><span>${esc(i.n)} × ${i.q}</span><span>${rp(i.p*i.q)}</span></div>`).join("")}
 <div class="tot" style="margin-top:12px"><span>Total</span><span>${rp(o.total)}</span></div>
 <h3 style="font-size:1.05rem;margin:16px 0 10px">Pelacakan</h3>${timeline(o)}
 ${final?"":`<form class="f" id="tkf"><label>Info pelacakan baru<input name="tx" placeholder="mis. Pesanan dibawa kurir"></label><label>Lokasi terakhir (opsional)<input name="lc" placeholder="mis. Jl. Pandanaran, Semarang"><span class="err" id="te"></span></label><button class="btn ghost">Tambah pelacakan</button></form>`}
 <div class="acts">${NEXT[o.status].map(s=>`<button class="btn${s==="dibatalkan"?" ghost":""}" ${A("st",o.no,s)}>${s==="dibatalkan"?"Batalkan pesanan":"Tandai "+(s==="siap"?(o.met==="antar"?"dikirim":"siap diambil"):ST[s].toLowerCase())}</button>`).join("")}<button class="btn ghost" ${A("receipt",o.no)}>Struk / kirim Gmail</button><button class="btn ghost" ${A("close")}>Tutup</button></div>`);
 const f=$("#tkf");
 if(f)f.onsubmit=e=>{e.preventDefault();
  if(f.elements.tx.value.trim().length<3){$("#te").textContent="Isi info pelacakan minimal 3 huruf.";return}
  withLoading("Menyimpan pelacakan…",async()=>{
   try{upd(await api("admin/track",{body:{no,tx:f.elements.tx.value.trim(),lc:f.elements.lc.value.trim()}}));showOrder(no);toast("Pelacakan ditambahkan")}
   catch(x){if(!adminErr(x))toast(x.message)}},150)}}
function confirmCancel(no){openModal(`<h2 id="mt">Batalkan pesanan?</h2><p>Pesanan ${esc(no)} akan dibatalkan dan stok barangnya dikembalikan. Tindakan ini tidak bisa diurungkan.</p><div class="acts"><button class="btn" ${A("yes",no)}>Ya, batalkan</button><button class="btn ghost" ${A("ord",no)}>Kembali</button></div>`)}
function setStatus(no,s){const o=known[no];if(!o||!NEXT[o.status].includes(s))return;
 withLoading("Memperbarui status…",async()=>{
  try{const r=await api("admin/status",{body:{no,s}});upd(r);
   if(s==="dibatalkan")await loadProducts();
   renderAdmin();renderGrid();renderCats();renderCart();if(s==="selesai")renderReport();
   showOrder(no);toast("Status: "+stLabel(r))}
  catch(x){if(!adminErr(x)){toast(x.message);try{await loadAdmin();renderAdmin()}catch(e){}}}},150)}

async function renderReport(){
 const f=$("#rf").value,t=$("#rt").value,box=$("#rep");
 try{repRows=(await api("admin/report",{qs:"&from="+encodeURIComponent(f)+"&to="+encodeURIComponent(t)})).rows}
 catch(e){if(!adminErr(e))box.innerHTML=`<p class="err">${esc(e.message)}</p>`;return}
 const sum=repRows.reduce((a,o)=>a+o.total,0);
 box.innerHTML='<p class="note">Laporan hanya menghitung pesanan berstatus Selesai (menurut tanggal selesai). Angka ini omzet penjualan, bukan keuntungan.</p>'+(repRows.length?`<div class="scroll"><table class="tbl"><thead><tr><th scope="col">Nomor</th><th scope="col">Tanggal</th><th scope="col">Pelanggan</th><th scope="col">Total</th></tr></thead><tbody>${repRows.map(o=>`<tr><td>${esc(o.no)}</td><td>${fmt(o.t)}</td><td>${esc(o.nama)}</td><td>${rp(o.total)}</td></tr>`).join("")}</tbody></table></div><div class="tot" style="margin-top:12px"><span>${repRows.length} transaksi</span><span>${rp(sum)}</span></div>`:'<p class="sub">Belum ada pesanan selesai pada rentang ini.</p>')}
function exportCSV(){const r=repRows;if(!r.length){toast("Tidak ada data untuk diekspor");return}
 const q=v=>{let s=String(v);if(/^[=+\-@]/.test(s))s="'"+s;return '"'+s.replace(/"/g,'""')+'"'};
 const csv=["Nomor,Tanggal,Pelanggan,Total",...r.map(o=>[q(o.no),q(fmt(o.t)),q(o.nama),o.total].join(","))].join("\n");
 const a=document.createElement("a");a.href=URL.createObjectURL(new Blob(["\ufeff"+csv],{type:"text/csv"}));a.download="laporan-penjualan.csv";document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),1000)}

/* ---------- 7b. AKUN ADMIN, STRUK & EMAIL ---------- */
const validUser=u=>/^[a-z0-9._]{4,20}$/i.test(u.trim());
function saveAccount(e){e.preventDefault();const u=$("#au").value,cur=$("#ap").value,nw=$("#an").value,err=$("#ae");err.textContent="";
 if(!validUser(u)){err.textContent="Username 4-20 karakter: huruf, angka, titik, atau garis bawah.";return}
 if(nw&&nw.length<8){err.textContent="Kata sandi baru minimal 8 karakter.";return}
 withLoading("Menyimpan akun…",async()=>{
  try{const r=await api("admin/account",{body:{un:u,cur,nw}});adminUser=r.user;$("#ap").value="";$("#an").value="";toast("Akun admin diperbarui")}
  catch(x){if(!adminErr(x))err.textContent=x.message}},200)}

function receiptText(o){const L=["STRUK PEMESANAN - "+STORE.name,"Kode pesanan: "+o.no,"Tanggal: "+fmt(o.t),"Penerima: "+o.nama+" ("+o.tel+")","Pemenuhan: "+(o.met==="antar"?"Diantar ke "+o.al:"Ambil di toko"),"Pembayaran: "+o.bay,"","Rincian:"];
 o.items.forEach(i=>L.push("- "+i.n+" x "+i.q+" @ "+rp(i.p)+" = "+rp(i.p*i.q)));
 L.push("","TOTAL: "+rp(o.total),"Status terakhir: "+stLabel(o),"","Lacak pesanan Anda dengan kode di atas. Terima kasih sudah berbelanja!");return L.join("\n")}
const mailLink=(to,su,body)=>"https://mail.google.com/mail/?view=cm&fs=1&to="+encodeURIComponent(to)+"&su="+encodeURIComponent(su)+"&body="+encodeURIComponent(body);
function openReceipt(no){const o=known[no];if(!o)return;
 const mail=o.email?`<a class="btn" href="${esc(mailLink(o.email,"Struk pesanan "+o.no+" - "+STORE.name,receiptText(o)))}" target="_blank" rel="noopener">Kirim ke Gmail</a>`:"";
 openModal(`<div class="rcp"><h2 id="mt">${esc(STORE.name)}</h2><p class="sub" style="margin:0 0 10px">Struk pemesanan</p>
 <div class="row2"><span>Kode</span><b class="code" style="font-size:.95rem">${esc(o.no)}</b></div>
 <div class="row2"><span>Tanggal</span><span>${fmt(o.t)}</span></div>
 <div class="row2"><span>Penerima</span><span>${esc(o.nama)} · ${esc(o.tel)}</span></div>
 <div class="row2"><span>Gmail</span><span>${esc(o.email||"-")}</span></div>
 <div class="row2"><span>Pemenuhan</span><span>${o.met==="antar"?"Diantar: "+esc(o.al):"Ambil di toko"}</span></div>
 <div class="row2"><span>Pembayaran</span><span>${esc(o.bay)}</span></div>
 ${o.items.map(i=>`<div class="row2"><span>${esc(i.n)} × ${i.q} <small>@ ${rp(i.p)}</small></span><span>${rp(i.p*i.q)}</span></div>`).join("")}
 <div class="tot" style="margin-top:12px"><span>Total</span><span>${rp(o.total)}</span></div></div>
 <div class="acts">${mail}<button class="btn ghost" ${A("print")}>Cetak / simpan PDF</button><button class="btn ghost" ${A("close")}>Tutup</button></div>
 ${o.email?'<p class="sub" style="font-size:.78rem;margin:10px 0 0">Tombol Gmail membuka jendela tulis email berisi struk; email dikirim dari akun Gmail yang sedang dipakai di browser ini.</p>':""}`)}
function mailHistory(mail){const l=mine.filter(o=>(o.email||"")===mail);if(!l.length){toast("Belum ada pesanan untuk Gmail ini");return}
 const body=["RIWAYAT PEMESANAN - "+STORE.name,"",...l.map(o=>o.no+" | "+fmt(o.t)+" | "+stLabel(o)+" | "+rp(o.total)+"\n  "+o.items.map(i=>i.n+" x "+i.q).join(", "))].join("\n");
 window.open(mailLink(mail,"Riwayat pemesanan - "+STORE.name,body),"_blank","noopener")}

/* ---------- 8. ROUTER ---------- */
const viewFromHash=()=>{const h=location.hash.slice(1);return VIEWS.includes(h)?h:"beranda"};
async function route(){const h=location.hash.slice(1)||"beranda";let v=viewFromHash();
 if(v==="admin"&&!admin){v="beranda";openLogin()}
 currentView=v;
 $$(".view").forEach(s=>{s.hidden=s.dataset.view!==v});
 $$("[data-nav]").forEach(a=>{if(a.dataset.nav===v)a.setAttribute("aria-current","page");else a.removeAttribute("aria-current")});
 const el=VIEWS.includes(h)?null:document.getElementById(h);
 if(el)el.scrollIntoView();else window.scrollTo(0,0);
 if(v==="admin"){
  $("#au").value=adminUser;fillStoreForm();
  try{await Promise.all([loadAdmin(),loadProducts()])}catch(e){if(!adminErr(e))toast(e.message)}
  renderAdmin();await renderReport()}
 if(v==="pesanan")await renderMine();
 if(v==="lacak")await renderTrack()}

/* ---------- 9. EVENT (delegasi) ---------- */
const ACTIONS={
 add:id=>{const x=byId(id);if(!x||!avail(x)){toast("Produk sedang tidak tersedia");return}setQty(id,(cart[id]||0)+1);toast(x.n+" masuk keranjang")},
 inc:id=>setQty(id,(cart[id]||0)+1),
 dec:id=>setQty(id,(cart[id]||0)-1),
 rm:id=>setQty(id,0),
 filter:c=>{filterCat=c;renderChips();renderGrid()},
 tile:c=>{ACTIONS.filter(c);$("#katalog").scrollIntoView({behavior:"smooth"})},
 det:showProd,
 "cart-open":()=>drawer(true),
 "cart-close":()=>drawer(false),
 checkout:openCheckout,
 close:closeModal,
 track:no=>{closeModal();goTrack(no)},
 copy:copyCode,receipt:openReceipt,print:()=>window.print(),"mail-history":mailHistory,
 ord:showOrder,
 st:(no,s)=>s==="dibatalkan"?confirmCancel(no):setStatus(no,s),
 yes:no=>setStatus(no,"dibatalkan"),
 scroll:(id,_,el)=>{$$("[data-act=scroll]").forEach(b=>b.classList.toggle("on",b===el));const t=document.getElementById(id);if(t)t.scrollIntoView({behavior:"smooth"})},
 csv:exportCSV,
 logout,
 cat:()=>{const w=$("#cat"),words=["Meong!","Mau beli apa?","Purr…","Stok aman, kok."];$("#bub").textContent=words[Math.floor(Math.random()*words.length)];w.classList.add("hop");setTimeout(()=>w.classList.remove("hop"),1200)}
};
document.addEventListener("click",e=>{
 const a=e.target.closest('a[href^="#"]');
 if(a&&a.hash===location.hash)route(); // klik tautan ke halaman yang sedang aktif tetap diproses
 if(e.target.id==="ov"){drawer(false);closeModal();return}
 const el=e.target.closest("[data-act]");if(!el)return;
 const fn=ACTIONS[el.dataset.act];if(fn)fn(el.dataset.v,el.dataset.v2,el)});
document.addEventListener("change",async e=>{const d=e.target.dataset||{};
 try{
  if(d.stk){const x=byId(d.stk);if(!x)return;
   const r=await api("admin/stock",{body:{id:x.id,stock:Math.max(0,parseInt(e.target.value,10)||0)}});x.s=r.stock;afterProductChange();toast("Stok "+x.n+" diperbarui")}
  else if(d.av){const x=byId(d.av);if(!x)return;
   const r=await api("admin/stock",{body:{id:x.id,active:e.target.checked}});x.a=r.active;afterProductChange();toast(x.n+(x.a?" ditandai tersedia":" ditandai tidak tersedia"))}
 }catch(err){if(!adminErr(err))toast(err.message);try{await loadProducts()}catch(x){}afterProductChange()}});
document.addEventListener("keydown",e=>{if(e.key==="Escape"){drawer(false);closeModal()}});
addEventListener("hashchange",()=>{viewFromHash()===currentView?route():withLoading("Memuat halaman…",route,200)});
// admin: periksa pesanan baru tiap 30 detik selama halaman admin terbuka
setInterval(async()=>{
 if(!admin||currentView!=="admin"||document.hidden)return;
 try{const n=orders.length;await loadAdmin();if(orders.length>n)toast("Pesanan baru masuk!");renderAdmin()}
 catch(e){adminErr(e)}},30000);

/* ---------- 10. INIT ---------- */
function init(){
 $("#ldCat").innerHTML=$(".walker .flip").innerHTML; // kucing yang sama dipakai untuk loading
 $("#fst").innerHTML='<option value="">Semua status</option>'+Object.entries(ST).map(([k,v])=>`<option value="${k}">${v}</option>`).join("");
 renderChips();renderCats();renderGrid();renderCart();
 $("#q").oninput=renderGrid;$("#sort").onchange=renderGrid;
 $("#osr").oninput=renderAdmin;$("#fst").onchange=renderAdmin;
 $("#rf").onchange=renderReport;$("#rt").onchange=renderReport;
 $("#trkf").onsubmit=e=>{e.preventDefault();withLoading("Mencari pesanan…",renderTrack,200)};
 $("#af").onsubmit=saveAccount;
 $("#sf").onsubmit=e=>{e.preventDefault();
  withLoading("Menyimpan profil…",async()=>{
   try{const r=await api("admin/store",{body:{address:$("#sadr").value,phone:$("#sphone").value,whatsapp:$("#swa").value,hours:$("#shours").value}});
    Object.assign(STORE,r.store);renderStoreInfo();toast("Profil toko disimpan")}
   catch(x){if(!adminErr(x))toast(x.message)}},150)};
 (async()=>{
  try{await loadProducts()}catch(e){$("#grid").innerHTML=`<div class="empty">${esc(e.message)}</div>`}
  try{const d=await api("me");admin=!!d.admin;csrf=d.csrf||"";adminUser=d.user||""}catch(e){}
  renderChips();renderCats();if(loaded)renderGrid();renderCart();renderStoreInfo();badge();route()})()}
init();
