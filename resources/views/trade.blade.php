<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{$title}} · Aplikasi Toko</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
@include('shell')
@php
$receipt=App\Http\Controllers\SettingsController::receipt();
$cfg['paper']=$receipt['paper'];
@endphp
<main class="page trade" x-data="trade({{ Js::from($cfg) }})" @beforeunload.window.capture="if(dirty){ $event.preventDefault(); $event.returnValue='' }">
<div class="heading"><h1 tabindex="-1">{{$title}}</h1><a href="/">Dashboard</a></div>
<div x-show="message" role="status" class="alert alert-success mb-3" x-text="message"></div>
<div x-show="error" role="alert" class="alert alert-error mb-3" x-text="error"></div>
@if(!$report && $kind==='kasir')
@include('checkout')
@else
@php
$order=!$report&&in_array($kind,['pembelian','po','request','transfer','opname']);
$wide=$order||(!$report&&in_array($kind,['retur','retur-beli','cart','pin']));
@endphp
@if(!$report && $cfg['cards'])
<div class="summary-grid">
@foreach($cfg['cards'] as $caption=>$value)
<div class="panel metric"><i class="fa-solid fa-money-bill {{['yellow','cyan','green'][$loop->index]}}"></i><div>{{strtoupper($caption)}}<b>Rp {{number_format($value,0,',','.')}}</b></div></div>
@endforeach
</div>
@endif
@if($order)
@include('order')
@elseif(!$report && $wide)
@include('trade-form')
@endif
<div @class(['layout'=>!$wide,'assets'=>$report&&$kind!=='struk'])>
@if($report)
<div class="forms">
@if($kind==='struk')
<section class="panel"><h2>+ Struk</h2><div class="pad">@include('receipt')</div></section>
<a class="green mb-3" href="/transaksi/kasir">Kembali ke kasir</a>
@else
@if($cfg['cards'])
@foreach($cfg['cards'] as $caption=>$value)
<div class="panel metric"><i class="fa-solid fa-wallet {{['green','cyan','blue','gray'][$loop->index]}}"></i><div>{{strtoupper($caption)}}<b>Rp {{number_format($value,0,',','.')}}</b></div></div>
@endforeach
@endif
<section class="panel"><h2><i class="fa-solid fa-search"></i> Filter Laporan</h2>
<form class="pad" @submit.prevent="filterPage">
<label>Tanggal Mulai<input type="date" x-model="filter.from" required></label>
<label>Tanggal Selesai<input type="date" x-model="filter.to" required></label>
@if($kind==='penjualan')
@foreach(['supplier'=>'Supplier','jenis'=>'Jenis Barang','sub'=>'Sub Jenis Barang'] as $key=>$label)
<label>{{$label}}<select x-model="filter.{{$key}}" @if($key==='jenis') @change="filter.sub=''" @endif><option value="">Semua {{$label}}</option><template x-for="r in options.{{$key}}.filter(o=>!o.jenis||!filter.jenis||o.jenis==filter.jenis)"><option :value="r.id" x-text="r.name"></option></template></select></label>
@endforeach
<label>Urutan Total Terjual<select x-model="filter.sort"><option value="desc">Paling Banyak Terjual</option><option value="asc">Paling Sedikit Terjual</option></select></label>
@elseif($kind==='hasil')
<label>Porsi mitra (%)<input type="number" min="0" max="100" x-model="filter.rate"></label>
@endif
<button class="green"><i class="fa-solid fa-search"></i>Filter</button>
</form></section>
@endif
</div>
@elseif(!$wide)
@include('trade-form')
@endif
<section class="panel">
<h2><i class="fa-regular fa-calendar"></i> {{$report?$title:'Daftar '.$title}}</h2>
<div class="pad">
@if($report&&$kind!=='struk')
<div class="text-center mb-5"><b class="block">{{strtoupper($title)}}</b>{{config('app.name')}}<br>{{date('d/m/Y',strtotime($cfg['filter']['from']))}} sampai {{date('d/m/Y',strtotime($cfg['filter']['to']))}}</div>
@if($cfg['warning'])<p class="notice">{{$cfg['warning']}}</p>@endif
@if($kind==='jurnal')<h3>Uang Kasir</h3>@endif
@if($kind!=='penjualan')@include('totals')@endif
@if($kind==='jurnal')
<h3>Penjualan Harian</h3>
<div class="scroll"><table><thead><tr><th>Barang</th><th>Total qty</th><th>Keluar (jual)</th><th>Sub profit</th></tr></thead><tbody><template x-for="r in daily"><tr><td x-text="r.Barang"></td><td x-text="fmt(r.Terjual)"></td><td x-text="fmt(r.Omzet)"></td><td x-text="fmt(r.Margin)"></td></tr></template></tbody></table></div>
<h3>Transaksi</h3>
@endif
@endif
@if(!$report||!in_array($kind,['laba','neraca']))
@include('trade-table')
@else
<button x-show="can('ekspor')" class="cyan mt-4" @click="window.print()">Print / PDF</button>
@endif
@if($report&&$kind==='penjualan')@include('totals')@endif
</div></section></div>
@endif
<dialog x-ref="document" class="receipt-dialog" @close="receiptDialogClosed();action='';error=''">
<h2 :class="{'receipt-dialog-heading':action==='print'}"><span x-text="action==='print'?'Cetak Struk?':detail?.number"></span><button class="ml-auto no-print" :class="{'receipt-dialog-close':action==='print'}" @click="$refs.document.close()">×<span x-show="action!=='print'"> Tutup</span></button></h2>
<div class="pad">
<p role="alert" x-show="error" x-text="error"></p>
<template x-if="action==='print'"><div class="receipt-prompt">@include('receipt')<div class="flex justify-center mt-5"><button class="blue" @click="printSaleReceipt()">Cetak</button></div></div></template>
<template x-if="action==='pay'"><form @submit.prevent="submit('pay')"><p x-text="'Sisa Rp '+fmt(detail.remaining)"></p><label>Nominal<input type="number" min="1" :max="detail.remaining" x-model="form.amount" required></label>@include('account')<button class="green" :disabled="busy">Bayar</button></form></template>
<template x-if="action==='cancel'"><form @submit.prevent="submit('cancel')"><label>Alasan pembatalan<textarea x-model="form.note" required></textarea></label><button class="red" :disabled="busy">Batalkan dokumen</button></form></template>
<div x-show="!['pay','cancel','print'].includes(action)">@include('receipt')</div>
</div></dialog>
</main><footer>Copyright © {{date('Y')}} APLIKASI TOKO <span>{{$area==='laporan'?'Data Laporan':'Transaksi'}}</span></footer></div></body></html>
