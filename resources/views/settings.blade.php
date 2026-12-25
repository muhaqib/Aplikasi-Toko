<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{$title}} · Aplikasi Toko</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
@include('shell')
<main class="page settings" x-data="settings({{ Js::from($cfg) }})" @beforeunload.window.capture="if(dirty){$event.preventDefault();$event.returnValue=''}">
<div class="heading"><h1 tabindex="-1">{{$title}}</h1><a href="/">Dashboard</a></div>
<p role="alert" x-show="error" class="alert alert-error mb-3" x-text="error"></p>
<p role="status" x-show="message" class="alert alert-success mb-3" x-text="message"></p>
@if($kind==='log')
<div class="layout history">
@foreach([true,false] as $left)
<section class="panel" x-data="logTable({{$left?'months,true':'rows,false'}})">
<h2><i class="fa-regular fa-calendar"></i>{{$left?'Pilih Histori':'Daftar Histori'}} <span class="ml-auto" x-text="month"></span></h2>
<div class="pad">
@if($left)<p class="mb-4">Cari dengan format tahun-bulan, misalnya {{today()->format('Y-m')}}.</p>@endif
<div class="tools"><div>Show <select x-model.number="limit" aria-label="Jumlah baris">@foreach([10,25,50,100] as $n)<option>{{$n}}</option>@endforeach</select> entries</div>
<label>Search <input type="search" x-model="query"></label></div>
<div class="scroll"><table><thead><tr>
@foreach($left?['month'=>'Log',''=>'#']:['time'=>'Tgl.','type'=>'Tipe','text'=>'Keterangan','user'=>'User'] as $key=>$caption)
<th><button @click="order('{{$key}}')">{{$caption}} @if($key)<i class="fa-solid fa-sort"></i>@endif</button></th>
@endforeach
</tr></thead><tbody>
<template x-for="(r,i) in visible" :key="i"><tr>
@if($left)
<td x-text="'Histori bulan '+r.slice(5)+'/'+r.slice(0,4)"></td><td><button class="green" @click="select(r)" :disabled="month===r"><i class="fa-solid fa-clock-rotate-left"></i> Detail</button></td>
@else
<td x-text="r.time.slice(0,10).split('-').reverse().join('/')+' '+r.time.slice(11,16)"></td><td x-text="r.type"></td><td x-text="r.text"></td><td x-text="r.user"></td>
@endif
</tr></template>
<tr x-show="!visible.length"><td colspan="4">Belum ada histori yang sesuai.</td></tr>
</tbody></table></div>
@include('operations-pages',['area'=>'histori'])
</div></section>
@endforeach
</div>
@elseif($kind==='backup')
<section class="panel max-w-2xl"><h2><i class="fa-solid fa-database"></i> Backup Database</h2>
<form class="pad" @submit.prevent="submit($el,'/pengaturan/backup')">@csrf
<p class="mb-4">Unduh salinan database MySQL dalam format SQL. Simpan di lokasi aman karena file berisi data pelanggan dan transaksi. Foto produk dan konfigurasi aplikasi tidak disertakan.</p>
<label>Password administrator<input name="current_password" type="password" required autocomplete="current-password"></label>
<button class="green" :disabled="busy" x-text="busy?'Membuat backup…':'Unduh Backup SQL'"></button></form></section>
@elseif($kind==='struk')
<div class="layout warehouse">
<section class="panel"><h2>+ Pengaturan Struk</h2>
<form class="pad" @input="dirty=true" @submit.prevent="submit($el,'/pengaturan/struk')">@csrf
<fieldset @disabled(!in_array('ubah',$rights))>
<label>Logo Struk<input type="file" name="logo" x-ref="logo" accept="image/png,image/jpeg" @change="selectLogo($el)" :disabled="busy"></label>
<small>PNG atau JPG, maksimal 256 KB dan 2048 × 2048 piksel.</small>
<input type="hidden" name="remove_logo" :value="removeLogo ? 1 : 0">
<button type="button" x-show="logoPreview || (receipt.logo && !removeLogo)" :disabled="busy" @click="clearLogo()">Hapus Logo</button>
<div class="grid sm:grid-cols-2 gap-x-4">
@foreach(['name'=>'Nama Toko','address'=>'Alamat Toko','info'=>'Keterangan','phone'=>'No. Telp/HP'] as $key=>$label)
<label>{{$label}} (Header Struk)<input name="{{$key}}" x-model="receipt.{{$key}}" @required($key==='name')></label>
@endforeach
</div>
<label>Catatan Struk (Footer Struk)<textarea rows="5" name="footer" x-model="receipt.footer"></textarea></label>
<label>Ukuran kertas<select name="paper" x-model="receipt.paper"><option value="58">58 mm</option><option value="80">80 mm</option><option>A4</option></select></label>
<button class="green" :disabled="busy">Simpan Tampilan Struk</button>
</fieldset></form></section>
<section class="panel"><h2><i class="fa-regular fa-calendar"></i> Struk</h2>
<div class="pad"><article class="ticket" :data-paper="receipt.paper">
<div class="receipt-brand" :class="{'receipt-brand-centered':!(logoPreview || (receipt.logo && !removeLogo))}">
<template x-if="logoPreview || (receipt.logo && !removeLogo)"><img class="receipt-logo" :src="logoPreview || receipt.logo" alt="Logo toko"></template>
<div class="receipt-name"><strong x-text="receipt.name"></strong><template x-if="receipt.address"><br><span x-text="receipt.address"></span></template><template x-if="receipt.phone"><br><span x-text="receipt.phone"></span></template><template x-if="receipt.info"><br><span x-text="receipt.info"></span></template></div>
</div><div class="text-center">STRUK PENJUALAN</div>
<hr>Nomor TRX-001<br>{{now()->format('d/m/Y H:i')}}<br>Petugas · {{auth()->user()->name}}<br>Cash<hr>
<b>Contoh barang</b><div class="flex justify-between"><span>2 × 5.000</span><span>10.000</span></div><hr>
@foreach(['Total awal'=>'10.000','Diskon'=>'0','Total'=>'10.000','Bayar'=>'20.000','Kembali'=>'10.000'] as $key=>$value)
<div class="flex justify-between"><span>{{$key}}</span><span>{{$value}}</span></div>
@endforeach
<p class="text-center mt-4 whitespace-pre-line" x-text="receipt.footer"></p>
</article></div></section></div>
@else
@include('print-labels')
@endif
</main>
<footer>Copyright © {{date('Y')}} APLIKASI TOKO <span>{{$title}}</span></footer></div></body></html>
