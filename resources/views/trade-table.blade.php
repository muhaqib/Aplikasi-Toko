@if($kind==='struk')
<form class="tools" @submit.prevent="filterPage"><label>Mulai<input type="date" x-model="filter.from" required></label><label>Sampai<input type="date" x-model="filter.to" required></label><button class="green">Filter</button></form>
@endif
<div class="tools">
<div class="flex gap-1 items-center">Show <select x-model.number="limit"><option>10</option><option>25</option><option>50</option><option>100</option></select> entries</div>
<details class="relative"><summary class="gray">Show / hide</summary><div class="popup"><template x-for="k in fields"><label><input type="checkbox" :value="k" x-model="hide"> <span x-text="labels[k]||k"></span></label></template></div></details>
<div class="grouped" x-show="can('ekspor')"><button class="pale" @click="exportTable('csv')">CSV</button><button class="yellow" @click="exportTable('print')">PDF</button><button class="green" @click="exportTable('xlsx')">Excel</button><button class="cyan" @click="exportTable('print')">Print</button></div>
@if($kind==='struk'||$kind==='ongkir')
<select x-model="methodFilter"><option value="">Jenis pembayaran</option><option>Cash</option><option>Transfer</option><option>RFID</option><option>Tempo</option></select>
@endif
@if($kind==='cart')<select x-model="query"><option value="">Pilih kasir</option><template x-for="n in [...new Set(rows.map(r=>r.operator))]"><option x-text="n"></option></template></select>@endif
<input x-model.debounce.300ms="query"  type="search" placeholder="Cari data ...">
</div>
<div class="scroll"><table><thead><tr>
@if(!$report||$kind==='struk')<th class="no-print">#</th>@endif
<template x-for="k in visibleFields" :key="k"><th><button @click="ascending=sort!==k||!ascending;sort=k" x-text="labels[k]||k"></button><i class="fa-solid fa-sort"></i></th></template>
</tr></thead><tbody>
<template x-for="(r,i) in printing?filtered:visible" :key="i"><tr>
@if(!$report||$kind==='struk')
<td class="no-print"><div class="grouped">
@if($kind==='struk')
<button class="gray" @click="detail=r;layout='80';action='';window.scrollTo(0,0)">Struk</button><button class="green" @click="layout='A4';review(r,'invoice')">Invoice</button>
@elseif($kind==='cart')
<button class="red" x-show="can('batal')" @click="removeCart(r)">Hapus</button>
@elseif($kind==='hold')
<button class="cyan" @click="detail=r">Detail</button><a class="green" x-show="r.status==='Hold'" :href="'/transaksi/kasir?hold='+r.id">Cart</a>
@else
<button class="cyan" @click="review(r)">{{in_array($kind,['bank','lain','brankas','pembelian','ongkir','retur'])?'Struk':'Detail'}}</button>
@endif
@if(!$report)
@if(in_array($kind,['piutang','supplier','tagihan']))
<button class="green" x-show="r.remaining>0&&can('buat')" @click="review(r,'pay')">+ Bayar</button>
@elseif(in_array($kind,['opname','request','po']))
<button class="green" x-show="can('setujui')&&['Diajukan','Draf'].includes(r.status)" @click="detail=r;submit('approve')">Setujui</button>
@elseif($kind==='retur')
<button class="green" x-show="r.status==='Inspeksi'&&can('setujui')" @click="detail=r;submit('restock')">Stock In</button>
@elseif($kind==='ongkir')
<button class="blue" @click="layout='A4';review(r,'shipping')">Surat Jalan</button>
@endif
@if(in_array($kind,['opname','request','po','hold','dpc']))
<button class="red" x-show="can('batal')&&['Draf','Diajukan','Hold'].includes(r.status)" @click="review(r,'cancel')">Batal</button>
@endif
@endif
</div></td>
@endif
<template x-for="k in visibleFields" :key="k"><td x-text="show(r,k)" :class="{'font-bold text-green-700':k==='status'&&['Lunas','Selesai','Diterima'].includes(r[k])}"></td></template></tr></template>
<tr x-show="!filtered.length"><td colspan="25" class="text-center" x-text="query?'Data tidak ditemukan':'Belum ada data'"></td></tr>
</tbody></table></div>
<div class="tools mt-4"><span x-text="filtered.length+' data'"></span><div class="pages"><button :disabled="page<=1" @click="page--">Previous</button><button class="blue" x-text="page+' / '+pages"></button><button :disabled="page>=pages" @click="page++">Next</button></div></div>
