<div class="forms" x-show="can('buat')" @input="dirty=true">
@if($kind==='po')
<section class="panel"><h2>+ Buat Rekap PO</h2><div class="pad"><label>Keterangan<input x-model="form.note"></label>
<div class="notice"><b>Saran jumlah PO dari sistem</b>
<form class="tools" @submit.prevent="filterPage"><label>Hitung penjualan mulai<input type="date" x-model="filter.from" required></label><label>Sampai<input type="date" x-model="filter.to" required></label><button class="cyan">Muat periode</button></form>
<div class="grid md:grid-cols-4 gap-3"><label>Jarak antar pesanan<input type="number" min="0" x-model.number="days"></label><label>Lama barang sampai<input type="number" min="0" x-model.number="lead"></label><label>Hari pengaman<input type="number" min="0" x-model.number="safety"></label><label>Maks. produk<input type="number" min="1" x-model.number="max"></label></div>
<label><input type="checkbox" x-model="empty"> Sertakan produk yang stoknya kosong</label>
Rata-rata penjualan harian × hari cakupan dikurangi stok saat ini, dibulatkan ke atas.</div>
<label>Supplier<select x-model="form.supplier"><option value="">Semua supplier</option><template x-for="p in options.supplier"><option :value="p.id" x-text="p.name"></option></template></select></label>
<button class="cyan" @click="suggest()">Ambil Saran</button> <button class="blue" @click="suggest(true)">Tampilkan Produk</button>
</div></section>
@endif
@if($kind==='pembelian')
<div class="grid grid-cols-2 mb-3"><button :class="tab==='order'?'gray':'pale'" @click="tab='order'">Pemesanan / Order</button><button :class="tab==='po'?'gray':'pale'" @click="tab='po'">Surat PO</button></div>
<section class="panel pad" x-show="tab==='po'"><p>PO yang disetujui dan belum diterima penuh</p><template x-for="r in sources"><button class="blue m-1" @click="review(r)" x-text="r.number"></button></template><a class="cyan" href="/transaksi/po">Rekap PO</a></section>
@endif
<div class="layout warehouse">
<div>
<section class="panel"><h2>+ {{$title}}</h2><div class="pad">
@if(in_array($kind,['pembelian','transfer']))
<label>Dokumen asal<select x-model="form.parent" @change="$nextTick(()=>loadOrder())"><option value="">Tanpa dokumen asal</option><template x-for="r in sources"><option :value="r.id" x-text="r.number+' · '+r.status"></option></template></select></label>
<label>{{$kind==='transfer'?'ID TF dari DC':'Nomor nota supplier'}}<input x-model="form.reference"></label>
@endif
@if($kind==='pembelian')
<div class="grid md:grid-cols-2 gap-x-4"><label>Kode Pembelian<input readonly value="Otomatis"></label><label>Sales<input x-model="form.name"></label>
<label>Supplier<select x-model="form.supplier"><option value="">Pilih Supplier</option><template x-for="p in options.supplier"><option :value="p.id" x-text="p.name"></option></template></select></label>@include('account')</div>
<button class="cyan mb-3" :disabled="!form.supplier" @click="suggest(true)">Pilih Barang Checklist</button>
@endif
@if(in_array($kind,['pembelian','opname']))
<label>Lokasi stok<select :disabled="items.length>0" x-model="form.target"><option value="warehouse">Gudang</option><option value="shelf">Rak siap jual</option></select></label>
@endif
@if($kind!=='pembelian'&&$kind!=='po')
<label>Keterangan<textarea x-model="form.note"></textarea></label>
@endif
@if(in_array($kind,['transfer','request','po']))<p class="notice">Pencatatan lokal. Koneksi otomatis ke DC belum tersedia.</p>@endif
</div></section>
@if($kind!=='opname')
<section class="panel"><h2>+ Input Multiple Cart</h2><div class="pad">
<textarea placeholder="Tempel dari Excel, kolom kode dan qty dipisahkan tab" x-model="paste"></textarea><button class="green mt-2" @click="bulk()">Cari & Tambahkan</button>
</div></section>
@endif
</div>
<section class="panel"><h2>+ Input Barang</h2><form class="pad" @submit.prevent="addDraft">
<label>Kode Barang<select x-model="draft.id" @change="$nextTick(()=>selectProduct())" required><option value="">Pilih Barang</option><template x-for="p in products.filter(r=>r.tracked==='Stok')"><option :value="p.id" x-text="p.code+' · '+p.name"></option></template></select></label>
<label>Nama Barang / Stok<input readonly :value="product?product.name+' / '+fmt(product.stock):''"></label>
@if($kind==='opname')
<label>Lot<select x-model="draft.balance" required><option value="">Pilih lot</option><template x-for="b in lots.filter(r=>r.product==draft.id)"><option :value="b.id" x-text="b.lot+' · '+fmt(b[form.target])"></option></template></select></label>
@else
<label>Harga Beli<input type="number" min="0" x-model.number="draft.price"></label><label>Harga Jual<input type="number" min="0" x-model.number="draft.sell"></label>
@if($kind==='pembelian')
<label>Jumlah Potongan (Rp.)<input type="number" min="0" x-model.number="draft.cut"></label><label>Jumlah Pajak (%)<input type="number" min="0" max="100" step=".01" x-model.number="draft.tax"></label>
@endif
@endif
<label>{{$kind==='opname'?'Jumlah fisik':'Jumlah'}}<input type="number" min="0" step=".001" x-model.number="draft.qty" required></label>
<button class="green">Tambah</button>
</form></section></div>
<section class="panel"><h2>List Cart</h2><div class="pad"><div class="scroll"><table><thead><tr><th>Pilih</th><th>Barang</th>@if($kind==='opname')<th>Lot</th><th>Stok sistem</th>@else<th>Harga</th><th>Stok rak</th>@endif
@if($kind==='po')<th>Terjual</th><th>Saran</th><th>Dus / pcs</th>@endif
<th>Jumlah</th><th>Pot.</th><th>Pajak</th><th>Total</th><th></th></tr></thead><tbody>
<template x-for="(r,i) in invoice.lines" :key="r.balance??r.id"><tr>
<td><input type="checkbox" :checked="r.checked!==false" @change="items[i].checked=$event.target.checked"></td><td x-text="r.name"></td>@if($kind==='opname')<td x-text="r.lot"></td><td x-text="fmt(r.expected)"></td>@else<td x-text="fmt(r.price)"></td><td x-text="fmt(r.stock)"></td>@endif
@if($kind==='po')<td x-text="r.sold"></td><td x-text="r.suggested"></td><td x-text="r.box?Math.floor(r.qty/r.box)+' / '+(r.qty%r.box):'—'"></td>@endif
<td><input type="number" class="!w-24" min="0" step=".001" x-model.number="items[i].qty"></td><td x-text="fmt(r.cut)"></td><td x-text="fmt(r.vat)"></td><td x-text="fmt(r.total)"></td><td><button class="red" @click="items.splice(i,1)">×</button></td>
</tr></template></tbody></table></div>
<div class="ml-auto mt-3 max-w-sm">
@if($kind==='pembelian')
<label>Total Order<input readonly :value="fmt(invoice.total+Number(form.discount))"></label><label>Diskon<input type="number" min="0" x-model.number="form.discount"></label>
<label>Total Bayar<input readonly :value="fmt(invoice.total)"></label><label>Bayar<input type="number" min="0" x-model.number="form.paid"></label>
<label x-show="change<0">Jatuh tempo sisa angsuran<input type="date" :min="date" x-model="form.due"></label>
@endif
<p x-text="items.filter(r=>r.checked!==false).length+' produk dipilih'"></p>
<button class="green" :disabled="!items.length||busy" @click="submit()">Simpan {{$title}}</button>
</div></div></section></div>
