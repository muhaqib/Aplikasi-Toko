<div class="forms">
@if($kind==='hold')
<section class="panel"><h2>+ Detail Barang</h2><div class="pad">@include('receipt')</div></section>
@elseif($kind==='pin')
<div class="notice">Dokumen menunggu persetujuan. Gunakan hak akses supervisor pada menu asal. PIN member khusus pembayaran kartu.</div>
@elseif($kind==='cart')
<div class="notice">Hapus baris keranjang aktif dengan alasan. Transaksi Hold dan nota final tidak terpengaruh.</div>
@else
<section class="panel" x-show="can('buat')"><h2>+ {{$title}}</h2>
<form class="pad" @input="dirty=true" @submit.prevent="submit(kind==='saldo'&&shift?'close':'save')">
@if($kind==='saldo')
<label>Kasir<input readonly :value="operator"></label>
<p class="notice" x-show="shift" x-text="'Saldo sistem Rp '+fmt(balance)"></p>
<label><span x-text="shift?'Kas fisik saat tutup':'Nominal saldo awal'"></span><input type="number" min="0" x-model.number="form.amount" required></label>
<label x-show="shift">Alasan selisih<textarea x-model="form.note"></textarea></label>
@elseif(in_array($kind,['retur','retur-beli','ongkir']))
<label>Kode slip / invoice<input list="receipts" placeholder="Masukkan nomor dokumen" x-model="form.reference" @input="form.parent=sources.find(r=>r.number===$event.target.value)?.id;form.line=''" required></label>
<datalist id="receipts"><template x-for="r in sources"><option :value="r.number" x-text="r.time+' · '+fmt(r.amount)"></option></template></datalist>
<template x-if="origin"><div class="notice" x-text="origin.number+' · '+origin.operator+' · Rp '+fmt(origin.amount)"></div></template>
@if($kind==='ongkir')
<label>Nominal Ongkir<input type="number" min="0" x-model.number="form.amount" required></label>@include('account')
<label>Tanggal dikirim<input type="date" x-model="form.date" required></label>
<label>Alamat tujuan lengkap<textarea required x-model="form.address"></textarea></label>
<label>Atas Nama<input x-model="form.name" required></label><label>Nomor Handphone<input type="tel" x-model="form.phone" required></label>
@else
<label>Barang<select x-model="form.line" required><option value="">Pilih baris nota</option><template x-for="r in origin?.lines||[]"><option :value="r.id" x-text="r.name+' · tersedia '+fmt(r.qty-r.processed)"></option></template></select></label>
<label>Jumlah<input type="number" min=".001" step=".001" x-model="form.qty" required></label><label>Alasan retur<textarea x-model="form.note" required></textarea></label>
@endif
@elseif(in_array($kind,['lain','bank','brankas']))
<label>Pilih Aksi<select x-model="form.direction"><option>Masuk</option><option>Keluar</option>@if($kind==='brankas')<option value="Setoran">Setoran dari kasir</option>@endif</select></label>
<label>Kode transaksi<input readonly value="Otomatis saat disimpan"></label>
<label>Keterangan<textarea x-model="form.note" required></textarea></label>
<label>Tanggal<input readonly :value="date"></label><label>Nominal<input type="number" min="1" x-model.number="form.amount" required></label>
@elseif($kind==='kinerja')
<label>Tanggal<input type="date" x-model="form.date" required></label>
<button class="cyan mb-2" type="button" @click="Object.assign(form,options.daily[form.date]||{ordinary:0,voucher:0});dirty=true"><i class="fa-solid fa-rotate"></i> Ambil jumlah nota</button>
<p class="mb-3">Hitungan awal memakai jumlah nota pada tanggal terpilih. Nota dengan kode promo dihitung sebagai voucher. Periksa sebelum menyimpan.</p>
@foreach(['ordinary'=>'Jumlah Pembeli Biasa','voucher'=>'Jumlah Pembeli Voucher','visitors'=>'Jumlah Total Pengunjung'] as $key=>$label)
<label>{{$label}}<input type="number" min="0" x-model.number="form.{{$key}}" required></label>
@endforeach
@elseif($kind==='dpc')
<p class="notice">Draf internal. Belum mengubah harga kasir.</p>
<label>Nama Promo<input x-model="form.name" required></label><label>Ketentuan<textarea x-model="form.note" required></textarea></label>
@else
<label>Nomor Nota<input x-model="form.reference" required></label>
@if($kind==='supplier')
<label>Supplier<select x-model="form.supplier" required><option value="">Pilih Supplier</option><template x-for="s in options.supplier"><option :value="s.id" x-text="s.name"></option></template></select></label>
@elseif($kind==='tagihan')
<label>Jenis Tagihan<select x-model="form.category" required><option value="">Pilih Jenis</option><template x-for="s in options.tagihan"><option :value="s.id" x-text="s.name"></option></template></select></label>
@else
<p class="notice">Khusus migrasi piutang lama. Tagihan tempo dari kasir muncul otomatis.</p>
<label>Yang Menghutang<input x-model="form.name" required></label>
@endif
<div class="grid grid-cols-2 gap-2"><label>Tanggal<input type="date" x-model="form.date" required></label><label>Jatuh tempo<input type="date" :min="form.date" x-model="form.due" required></label></div>
<label>Total Nominal<input type="number" min="1" x-model.number="form.amount" required></label>
@endif
<button class="green" :disabled="busy" x-text="kind==='saldo'&&shift?'Tutup sesi':'Simpan Data'"></button>
</form></section>
@endif
</div>
