<template x-if="detail">
<div>
<article class="ticket" :data-paper="layout">
<div class="receipt-brand @if(!($receipt['logo'] ?? null)) receipt-brand-centered @endif">
@if($receipt['logo'] ?? null)<img class="receipt-logo" src="{{$receipt['logo']}}" alt="Logo toko">@endif
<div class="receipt-name"><strong>{{$receipt['name']}}</strong>
@foreach(['address','phone','info'] as $field)
@if($receipt[$field])<br>{{$receipt[$field]}}@endif
@endforeach
</div></div>
<div class="text-center"><span x-text="action==='shipping'?'SURAT JALAN':action==='invoice'?'INVOICE':(detail.kind==='kasir'?'STRUK PENJUALAN':detail.kind.toUpperCase())"></span></div>
<hr>
<div>Nomor <span x-text="detail.number"></span></div>
<div x-text="detail.time"></div>
<div x-text="'Petugas · '+detail.operator"></div>
<div x-text="detail.method||detail.label"></div>
<div x-text="detail.name||detail.supplierName"></div>
<div x-text="detail.reference"></div>
<div x-text="detail.address"></div><div x-text="detail.phone"></div>
<hr>
<template x-for="l in detail.lines||[]"><div class="mb-2">
<b x-text="l.name+(l.bonus?' · Bonus':'')"></b>
<div class="flex justify-between"><span x-text="fmt(l.qty)+' × '+fmt(l.price)"></span><span x-text="fmt(l.total)"></span></div>
<small x-show="l.cut||l.share" x-text="'Potongan '+fmt(+(l.cut||0) + +(l.share||0))"></small>
<div x-show="l.lot" x-text="l.lot"></div><div x-show="l.expected!=null" x-text="'Sistem '+fmt(l.expected)+' · Selisih '+fmt(l.qty-l.expected)"></div>
</div></template>
<hr>
<template x-for="key in ['gross','discount','tax','amount','paid','donation','change','remaining','in','out'].filter(k=>detail[k]!=null&&(k!=='tax'||detail.taxDisplay))">
<div class="flex justify-between" :class="{'font-bold':key==='amount'}"><span x-text="key==='gross'?'Total awal':key==='tax'?'Pajak':labels[key]"></span><span x-text="fmt(detail[key])"></span></div></template>
<p x-show="detail.refund" x-text="'Pengembalian Rp '+fmt(detail.refund)"></p><p x-show="detail.offset" x-text="'Koreksi tagihan Rp '+fmt(detail.offset)"></p><p x-text="detail.note"></p><p class="text-center mt-4 whitespace-pre-line">{{$receipt['footer']}}</p>
</article>
<div class="tools mt-3"><select x-model="layout"><option value="80">80 mm</option><option value="58">58 mm</option><option value="A4">A4</option></select><button class="green" @click="printDoc">Cetak dokumen</button></div>
</div>
</template>
<p x-show="!detail">Pilih dokumen untuk melihat detail.</p>
