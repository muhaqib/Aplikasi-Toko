<section class="panel no-print" id="wallet">
<h2><i class="fa-solid fa-wallet"></i> Transaksi Kartu Member</h2>
<div class="pad">
<form class="flex gap-2 flex-wrap items-end" @submit.prevent="walletRequest('lookup')">
<label class="grow !mb-0">ID kartu RFID / NFC
<input x-ref="scanner" :disabled="processing" x-model="scan" @input="card=null;walletError='';receipt='';clearPayment()" autocomplete="off" required maxlength="64" placeholder="Tempel kartu ke reader atau ketik ID lalu Enter"></label>
<button class="blue !h-[38px]" :disabled="processing"><i class="fa-solid fa-search"></i> Cek Saldo</button>
<button type="button" class="gray !h-[38px]" @click="card=null;scan='';clearPayment();walletError='';receipt='';$refs.scanner.focus()" :disabled="processing">Kartu lain</button>
</form>
<p role="status" class="text-green-800 font-bold mt-2" x-text="receipt"></p>
<template x-if="card"><div>
<div class="flex flex-wrap items-center justify-between gap-3 bg-slate-100 p-4 mt-3">
<div><strong x-text="card.name"></strong><p x-text="'Member '+card.member+' · ID '+card.code+' · '+card.status"></p></div>
<div>Saldo tersedia<strong class="block text-2xl" x-text="'Rp '+fmt(card.balance)"></strong></div>
<div class="flex gap-2" x-show="can('mutasi') && card.status==='Aktif'">
<button class="green" @click="startPayment('deposit')" :disabled="processing">+ Isi Saldo</button>
<button class="blue" @click="startPayment('payment')" :disabled="processing">Bayar</button></div></div>
<form x-show="mode" @submit.prevent="walletRequest(mode)" class="mt-4">
<div class="fields">
<label class="col-span-4">Nominal (Rp)<input type="number" x-model="nominal" min="1" max="999999999" required></label>
<label class="col-span-4" ><span x-text="mode==='payment'?'Nomor struk (wajib)':'Referensi isi saldo (opsional)'"></span><input x-model="reference" maxlength="80" :required="mode==='payment'"></label>
<label class="col-span-4" x-show="mode==='payment'">PIN kartu<input type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" x-model="walletPin" :required="mode==='payment'"></label>
</div>
<p class="mb-2" x-text="'Saldo setelah transaksi Rp '+fmt(+card.balance+(mode==='deposit'?1:-1)*Number(nominal))"></p>
<button class="green" :disabled="processing" x-text="mode==='deposit'?'Konfirmasi uang diterima':'Konfirmasi pembayaran'"></button>
<button type="button" class="gray" @click="clearPayment" :disabled="processing">Batal</button>
</form>
<details class="mt-4" open><summary class="font-bold">Riwayat kartu · 50 transaksi terakhir</summary>
<div class="scroll mt-2"><table><thead><tr><th>Waktu</th><th>Jenis</th><th>Referensi</th><th>Nominal</th><th>Saldo awal</th><th>Saldo akhir</th><th>Petugas</th></tr></thead>
<tbody><template x-for="e in card.entries" :key="e.id"><tr><td x-text="e.created_at"></td><td x-text="e.operation==='deposit'?'Isi saldo':'Bayar'"></td><td x-text="e.reference||'#'+e.id"></td><td x-text="fmt(e.amount)"></td><td x-text="fmt(e.opening)"></td><td x-text="fmt(e.closing)"></td><td x-text="e.operator"></td></tr></template>
<tr x-show="!card.entries.length"><td colspan="7">Belum ada transaksi.</td></tr></tbody></table></div></details>
</div></template>
<p role="alert" class="mt-2" x-text="walletError"></p>
</div></section>
