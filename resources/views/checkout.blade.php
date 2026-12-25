<div class="notice" x-show="!shift">Buka sesi sebelum berjualan. <a class="green" href="/transaksi/saldo">Saldo Awal</a></div>
<div class="summary-grid">
<div class="panel pad">
<input list="members" placeholder="ID member / nama member" x-model="memberSearch" @input="wallet=null;form.pin='';form.member=options.member.find(m=>m.code===memberSearch)?.id||'';dirty=true" aria-label="ID member">
<datalist id="members"><template x-for="m in options.member"><option :value="m.code" x-text="m.name"></option></template></datalist>
<div class="pair"><b>Member</b><input readonly :value="person?.name||'Umum'"></div>
<div class="pair"><b>Potongan</b><input readonly :value="(person?.discount||0)+' %'"></div>
</div>
<div class="panel pad"><div class="pair"><b>No. Nota</b><input readonly value="Auto Generate"></div><div class="pair"><b>Kasir</b><input readonly :value="operator"></div><a href="/transaksi/hold" class="text-blue-700">Lanjutkan transaksi hold →</a></div>
<div class="panel pad text-center self-stretch"><h3>SUB TOTAL BELANJA</h3><p x-text="'('+fmt(invoice.before)+' − '+fmt(invoice.before-invoice.net)+')'"></p><strong class="text-3xl" x-text="'Rp '+fmt(invoice.total)"></strong></div>
</div>
<section class="panel pad">
<div class="scanbar">
<form @submit.prevent="scanProduct" class="flex"><input x-ref="scan" x-model="scan" placeholder="Masukkan kode produk" aria-label="Kode produk" autofocus><button class="gray" title="Cari barang"><i class="fa-solid fa-search"></i></button></form>
<button class="cyan" disabled title="Penyedia belum terhubung">TRX PPOB</button>
<input placeholder="Kode promo" x-model="form.promo" @input="dirty=true">
<form class="flex" @submit.prevent="identify"><input placeholder="Wallet ID NFC" x-model="form.code" @input="wallet=null;form.pin='';form.method='RFID';dirty=true"><button class="cyan" :disabled="busy">Cek</button></form>
</div>
<div class="layout warehouse">
<div class="scroll"><table><thead><tr><th>Barang</th><th>Harga @</th><th>Jumlah</th><th>Total</th><th>Potongan</th><th></th></tr></thead><tbody>
<template x-for="(r,i) in invoice.lines" :key="r.id"><tr><td><small x-text="r.code"></small><br><b x-text="r.name"></b></td><td x-text="fmt(r.price)"></td><td><input class="!w-24" type="number" step=".001" min=".001" x-model.number="items[i].qty" @input="dirty=true"><small class="error" x-show="r.tracked==='Stok'&&r.qty>r.stock">Stok kurang</small></td><td x-text="fmt(r.total)"></td><td x-text="fmt(r.cut)"></td><td><button class="red" @click="items.splice(i,1);dirty=true" title="Hapus"><i class="fa-solid fa-trash"></i></button></td></tr></template>
<tr x-show="!items.length"><td colspan="6" class="text-center">Pindai barcode atau cari barang untuk mulai.</td></tr></tbody></table></div>
<form class="paybox" @submit.prevent="submit()" @input="dirty=true">
<label>Pajak Struk<select x-model="form.taxDisplay"><option :value="false">Tidak Tampil</option><option :value="true">Tampil</option></select></label>
<label>Pembayaran<select x-model="form.method" @change="form.donation=0;form.paid=0;paidText='0';form.pin='';form.due=null;form.reference='';form.category=null"><option>Cash</option><option>Transfer</option><option>Tempo</option><option>RFID</option></select></label>
<label>Total Belanja<input readonly :value="fmt(invoice.net)"></label>
<label>Diskon<input type="number" min="0" x-model.number="form.discount" :disabled="!can('setujui')"></label>
<label x-show="invoice.tax">Pajak<input readonly :value="fmt(invoice.tax)"></label>
<label>Total Bayar<input readonly :value="fmt(invoice.total)"></label>
<template x-if="form.method==='Transfer'"><div>
<label>Jenis transfer<select x-model="form.category" required><option value="">Pilih</option><template x-for="t in options.transfer"><option :value="t.id" x-text="t.name"></option></template></select></label>
<label>Referensi<input x-model="form.reference" required></label><label>Dana diterima<input type="checkbox" required></label></div></template>
<label x-show="form.method==='Tempo'">Jatuh tempo<input type="date" :min="date" x-model="form.due"></label>
<p class="mb-2" x-show="form.method==='RFID'" x-text="wallet?'Saldo kartu Rp '+fmt(wallet.balance):'Pindai Wallet ID NFC lalu tekan Enter.'"></p>
<label x-show="form.method==='RFID'">PIN Kartu<input type="password" inputmode="numeric" maxlength="6" x-model="form.pin" autocomplete="new-password"></label>
<label x-show="['Cash','Tempo'].includes(form.method)"><span x-text="form.method==='Tempo'?'Uang muka':'Bayar'"></span><input type="text" inputmode="numeric" :value="paidText" @input="updatePaid($event)" @blur="formatPaid()"></label>
<template x-if="form.method==='Cash'"><div>
<label>Donasi<input type="number" min="0" x-model.number="form.donation"></label>
<label><span x-text="change<0?'Kurang':'Kembali'"></span><input readonly :value="fmt(Math.abs(change))"></label>
</div></template>
<label>Catatan<textarea placeholder="Masukkan catatan" x-model="form.note"></textarea></label>
<div class="flex flex-wrap justify-end gap-1"><button class="blue" :disabled="!shift||busy||!items.length||!can('buat')">Selesai Belanja</button><button class="gray" type="button" :disabled="!shift||busy||!items.length||!can('buat')" @click="submit('hold')">Simpan Dulu</button></div>
</form></div></section>
<dialog x-ref="find"><h2>Cari Barang <button class="ml-auto" @click="$refs.find.close()">Tutup</button></h2><div class="pad"><input autofocus x-model="picker" placeholder="Kode atau nama barang"><template x-for="p in products.filter(p=>(p.code+' '+p.name).toLowerCase().includes(picker.toLowerCase())).slice(0,60)"><button class="block p-3 text-left w-full hover:bg-gray-100" @click="add(p.id);$refs.find.close();scan='';$refs.scan.focus()" x-text="p.code+' · '+p.name+' · Rp '+fmt(p.price)+' · Stok '+fmt(p.stock)"></button></template></div></dialog>
