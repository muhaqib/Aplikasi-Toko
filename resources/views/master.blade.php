<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{$menu[$kind]}} · Aplikasi Toko</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
@php
$title=match($kind){'jenis'=>'Jenis Barang','tagihan'=>'Jenis Tagihan','tipe'=>'Data Tipe Member','aset'=>'Aset Barang','peringatan'=>'Peringatan Stok Barang',default=>$menu[$kind]};
$wide=in_array($kind,['barang','gudang','promo','peringatan']);
$editable=!in_array($kind,['aset','peringatan'])&&array_intersect($actions,['tambah','ubah']);
$standard=!in_array($kind,['member','kasir','nfc','tipe','barang']);
$cfg=compact('kind','fields','options','actions','rows','lots')+['csrf'=>csrf_token(),'user'=>auth()->id(),'restricted'=>auth()->user()->hasRole('Kasir Tenant')];
@endphp
@include('shell',['area'=>'master'])
<main class="page" x-data="pos({{ Js::from($cfg) }})" @beforeunload.window.capture="if (dirty) { $event.preventDefault(); $event.returnValue = '' }">
<div class="heading"><h1 tabindex="-1">{{$title}}</h1><a href="/">Dashboard</a></div>
<div class="toast toast-top z-50" x-show="message"><div class="alert alert-success" role="status" x-text="message"></div></div>
<div class="alert alert-error mb-3" x-show="Object.keys(errors).length" role="alert" x-text="Object.values(errors).flat().join(' ')" x-effect="if(Object.keys(errors).length&&!$refs.modal?.open)$el.scrollIntoView()"></div>
@if($kind==='nfc')
@include('wallet')
@endif
<div @class(['layout'=>!$wide||$editable,'product'=>$kind==='barang','warehouse'=>$kind==='gudang','assets'=>$kind==='aset']) @if(!$editable&&!in_array($kind,['aset','peringatan'])) style="display:block" @endif>
@if($kind==='aset')
<div><template x-for="m in metrics"><div class="panel metric"><i class="fa-solid" :class="[m[2],m[0].includes('Stok')?'fa-box':'fa-money-bill']"></i><div class="uppercase" x-text="m[0]+' · '+m[1]"></div></div></template></div>
@elseif($editable)
<div class="forms" id="editor">
@if($kind==='member')<div class="panel"><h2><i class="fa-regular fa-calendar"></i>Histori Poin</h2><div class="pad" x-text="detail?detail.name+' · Belum ada riwayat poin':'Klik detail untuk menampilkan histori poin disini'"></div></div>@endif
@if($kind==='nfc')<div class="panel pad !bg-blue-600 text-white"><b class="block text-3xl" x-text="'Rp. '+fmt(rows.reduce((s,r)=>s+Number(r.balance),0))"></b>TOTAL SALDO KARTU MEMBER</div>@endif
<section class="panel" x-data="{shown:true}" @reveal.window="shown=true"><h2><i class="fa-solid fa-plus"></i>{{$kind==='promo'?'Data Promo':'Tambah/Ubah '.$title}}<button class="ml-auto" @click="shown=!shown" aria-label="Lipat form" x-text="shown?'−':'+'"></button></h2>
<form x-show="shown" class="pad" id="editorForm" @submit.prevent="send(form)">
@if($kind==='nfc')<p class="mb-3">Pindai ID, pilih member dan buat PIN 6 digit. ID dan pemilik dikunci setelah disimpan. Saldo awal Rp0.</p>
@isset($menu['member'])<a href="/master/member" class="text-blue-700">+ Daftarkan member</a>@endisset
@endif
@include('fields',['side'=>'left'])
@if($kind==='barang')<div class="error" x-show="+form.price < +form.cost">Harga jual di bawah harga beli.</div>@endif
@if($kind!=='promo')
<button class="green" :disabled="busy||!can(form.id?'ubah':'tambah')" x-text="busy?'Menyimpan…':'Simpan Data'"></button>
<button class="gray" type="button" x-show="form.id||dirty" @click="reset">Batal</button>
@endif
</form></section></div>
@if($kind==='barang')<div class="forms" x-show="can('mutasi')">@include('stock')</div>
@elseif($kind==='gudang')<section class="panel forms"><h2><i class="fa-solid fa-right-left"></i>Catatan Gudang</h2><div class="pad">Input data gudang juga bisa dilakukan lewat menu transaksi order/pembelian.<br>@if(App\TradeCatalog::can('transaksi','pembelian'))<a class="cyan mt-3" href="/transaksi/pembelian">ORDER BARANG SEKARANG</a>@endif</div></section>
@elseif($kind==='promo')<section class="panel forms"><h2>+ Data Bonus</h2><div class="pad">@include('fields',['side'=>'right'])<button form="editorForm" class="green" :disabled="busy">Simpan Data Bonus dan Promo</button> <button class="gray" @click="reset">Batal</button></div></section>@endif
@endif
@if($wide)</div>@endif
@if($kind==='barang')
<section class="panel no-print" x-show="can('impor')" x-data="{shown:true}"><h2><i class="fa-solid fa-file"></i>Input Barang Lebih dari Satu
<button class="green" @click="download('template')">Unduh Format Input Barang</button>
<button class="blue" x-show="can('ekspor')" @click="download('data')">Unduh Data Barang Sesuai Format</button>
<button class="ml-auto" @click="shown=!shown" aria-label="Lipat impor" x-text="shown?'−':'+'"></button></h2>
<div class="pad" x-show="shown">
<label>Import file Excel<input x-ref="importFile" type="file" accept=".xlsx,.xls,.csv" @change="importExcel($event.target.files[0])" :disabled="busy"></label>
<p class="mb-4 text-sm">Unduh template, isi sheet Data, lalu unggah kembali. File maksimal 10 MB dan 2.000 baris per proses.</p>
<div class="tools mb-4"><textarea class="!h-24 flex-1" aria-label="Tempel data dari Excel" x-model="paste" placeholder="Atau tempel kolom yang disalin dari Excel. Gunakan ID referensi pada sheet Referensi."></textarea><button class="green" @click="preview" :disabled="!paste.trim()">Pratinjau Tempelan</button></div>
</div></section>
@endif
<section class="panel" x-data="{shown:true}">
@if($kind==='aset')
<div class="tabs tabs-border">@foreach(['shelf'=>'Aset Stok Siap Jual','warehouse'=>'Aset Stok Gudang','returned'=>'Aset Stok Retur'] as $key=>$text)<button class="tab" :class="{'tab-active':tab==='{{$key}}'}" @click="tab='{{$key}}'">{{$text}}</button>@endforeach</div>
@else
<h2><i class="fa-regular fa-calendar"></i>{{match($kind){'peringatan'=>'Data Barang dengan Stok Menipis','lantai'=>'Daftar Lantai',default=>'List '.$title} }}
@if($kind==='barang')<button class="green ml-auto" x-show="can('ekspor')" @click="download('scale')"><i class="fa-solid fa-scale-balanced"></i>Data Timbangan</button><button class="green" x-show="can('ekspor')" @click="download('data')">Export & Bulk Data</button>@endif
@if($wide)<button class="ml-auto" aria-label="Lipat daftar" @click="shown=!shown" x-text="shown?'−':'+'"></button>@endif
</h2>@endif
<div class="pad" x-show="shown">
<div class="tools">
@if(!in_array($kind,['member','tipe']))
<div class="flex items-center gap-2">{{$kind==='barang'||$kind==='nfc'?'Display':'Show'}}<select x-model.number="limit" aria-label="Jumlah baris">@foreach([10,25,50,100] as $n)<option>{{$n}}</option>@endforeach</select>@if($standard)entries @endif</div>
@endif
@if($wide)
<details class="relative"><summary class="gray">Show/Hide Kolom ▾</summary><div class="popup"><template x-for="k in allCols"><label><input type="checkbox" :checked="!hidden.includes(k)" @change="hidden=hidden.includes(k)?hidden.filter(h=>h!==k):cols.length>1?[...hidden,k]:hidden"> <span x-text="label(k)"></span></label></template></div></details>
@endif
@if($kind==='barang')
@foreach(['lantai'=>'Lantai','supplier'=>'Supplier','jenis'=>'Jenis Barang'] as $key=>$text)
<select x-model="filters.{{$key}}" aria-label="{{$text}}"><option value="">Pilih {{$text}}</option><template x-for="o in options.{{$key}}"><option :value="o.id" x-text="o.name"></option></template></select>
@endforeach
@elseif($standard)
<div class="grouped" x-show="can('ekspor')"><button class="pale" @click="download('csv')">CSV</button><button class="yellow" @click="download('print')" title="Pilih Simpan sebagai PDF">PDF</button><button class="green" @click="download('excel')">Excel</button><button class="cyan" @click="download('print')">Print</button></div>
@endif
<div class="grouped gap-2 {{$standard?'':'grow'}}">@if($standard)Search: @endif<input type="search" aria-label="Cari data" x-model.debounce.300ms="search" placeholder="{{$standard?'':($kind==='kasir'?'Cari nama, username, level...':'Cari data ...')}}">@if(!$standard)<i class="fa-solid fa-search"></i>@endif</div>
<button class="pale" x-show="search||Object.values(filters).some(Boolean)" @click="search='';filters={}">Reset filter</button></div>
<div class="scroll"><table><thead><tr>
@if(!in_array($kind,['aset','peringatan']))<th class="no-print"><button @click="key=''">{{$kind==='barang'?'Reset Sort':'#'}}</button></th>@endif
<template x-for="k in cols" :key="k"><th><button @click="dir=key===k?-dir:1;key=k;page=1"><span x-text="label(k)"></span><i class="fa-solid" :class="key!==k?'fa-sort':dir===1?'fa-sort-up':'fa-sort-down'"></i></button></th></template>
</tr></thead><tbody>
<template x-for="r in visible" :key="r.id"><tr>
@if(!in_array($kind,['aset','peringatan']))
<td class="no-print"><div class="grouped">
@if($kind==='akses')<button class="cyan" x-show="can('ubah')" @click="open('permissions',r)"><i class="fa-solid fa-user"></i>Role</button>@endif
@if($kind==='nfc')<button class="blue" @click="scan=r.code;walletRequest('lookup');document.getElementById('wallet').scrollIntoView()" title="Saldo dan riwayat"><i class="fa-solid fa-wallet"></i> Saldo</button>@endif
@if($kind==='member')<button class="blue"  @click="detail=r;window.scrollTo(0,0)" title="Histori poin"><i class="fa-solid fa-right-left"></i></button>@endif
@if($kind==='barang')<button :class="r.photo?'green':'blue'" @click="open('image',r)"><i class="fa-regular fa-image"></i>Image</button><button class="cyan" title="Koreksi stok rak" x-show="can('koreksi')&&lots.some(b=>b.product==r.id)" @click="lot='';open('correct',r)"><i class="fa-solid fa-box"></i></button>@endif
<button class="yellow" x-show="can('ubah')" @click="$dispatch('reveal');edit(r)" title="Ubah"><i class="fa-solid fa-pen"></i>@if($kind!=='member')Ubah @endif</button>
@if($kind==='kasir')<button class="gray" x-show="can('ubah')" @click="open('toggle',r)" x-text="r.active?'Disable':'Enable'"></button>@endif
<button class="red" x-show="can('hapus')" @click="open('delete',r)" title="Hapus"><i class="fa-solid fa-trash"></i>@if($kind!=='member')Hapus @endif</button>
@if($kind==='member')<button class="green" @click="navigator.clipboard.writeText(r.code);message='Kode disalin'" title="Salin kode"><i class="fa-solid fa-copy"></i></button>@endif
</div></td>@endif
<template x-for="k in cols" :key="k"><td><span x-text="display(r,k)"></span>@if($kind==='peringatan')<small class="block text-red-700 italic" x-show="k==='supplier'">Belum pernah memakai fitur order</small>@endif</td></template>
</tr></template>
<tr x-show="!visible.length"><td colspan="30" class="text-center" x-text="rows.length&&search?'Data tidak ditemukan':'No data available in table'"></td></tr>
</tbody>
@if($kind==='aset')<tfoot><tr><template x-for="k in cols"><th x-text="['stock','subtotal'].includes(k)?fmt(visible.reduce((s,r)=>s+Number(r[k]),0)):''"></th></template></tr></tfoot>@endif
</table></div>
<div class="tools mt-4 !mb-0"><span x-text="'Showing '+(visible.length?(current-1)*limit+1:0)+' to '+Math.min(current*limit,filtered.length)+' of '+filtered.length+' entries'"></span>
<div class="pages"><button :disabled="current<=1" @click="page=current-1">Previous</button><template x-for="p in pagination"><button :class="{blue:p===current}" x-text="p" @click="page=p"></button></template><button :disabled="current>=pages" @click="page=current+1">Next</button></div></div>
</div></section>
@if(!$wide)</div>@endif

<dialog x-ref="modal" @close="dialog='';errors={}"><h2 x-text="({permissions:'Hak Akses',delete:'Konfirmasi Hapus',toggle:'Ubah Status Akun',image:'Foto Barang',import:'Pratinjau Impor',correct:'Koreksi Stok Rak',pick:'Pilih Barang'})[dialog]"></h2>
<div class="pad">
<b x-text="target.name||target.code"></b>
<p role="alert" x-text="Object.values(errors).flat().join(' ')"></p>
<template x-if="dialog==='correct'"><form @submit.prevent="send({op:'correct',id:target.id,balance:lot,previous:lots.find(b=>b.id==lot).shelf,stock:$refs.correct.value,reason:$refs.reason.value})">
<label>Lot<select x-model="lot" required><option value="">Pilih lot</option><template x-for="b in lots.filter(b=>b.product==target.id)"><option :value="b.id" x-text="b.lot+' · rak '+fmt(b.shelf)"></option></template></select></label>
<label>Stok rak sesudah koreksi<input type="number" min="0" step=".001" x-ref="correct" required></label><label>Alasan<input x-ref="reason" required></label><button class="green" :disabled="busy">Simpan Koreksi</button></form></template>
<template x-if="dialog==='pick'"><div><input type="search" placeholder="Cari kode atau nama barang" x-model="query"><div class="scroll max-h-72"><template x-for="p in options.barang.filter(p=>p.name.toLowerCase().includes(query.toLowerCase()))"><button class="block p-3 w-full text-left hover:bg-gray-100" @click="form.barang=p.id;changed('barang');$refs.modal.close()" x-text="p.name"></button></template></div></div></template>
<div x-show="dialog==='permissions'"  class="scroll"><table><thead><tr><th>Menu</th>@foreach(App\MasterData::ACTIONS as $a)<th>{{$a}}</th>@endforeach</tr></thead>
@foreach($menu as $k=>$name)<tr><td>{{$name}}</td>@foreach(App\MasterData::ACTIONS as $a)<td><input aria-label="{{$name}} {{$a}}" type="checkbox" value="{{$k}}.{{$a}}" x-model="selected"></td>@endforeach</tr>@endforeach
</table>
@foreach(App\TradeCatalog::OPERATIONS as $group=>$links)
<table><thead><tr><th>{{$group}}</th>@foreach(App\TradeCatalog::operationsRights($group) as $right)<th>{{$right}}</th>@endforeach</tr></thead>
@foreach($links as $key=>$text)<tr><td>{{$text}}</td>@foreach(App\TradeCatalog::operationsRights($group) as $right)<td>
@if($group!=='pengaturan'||($key!=='backup'&&($right==='lihat'||($key==='struk'?$right==='ubah':$right==='ekspor'))))
<input type="checkbox" x-model="selected" value="{{$group}}-{{$key}}.{{$right}}" aria-label="{{$text}} {{$right}}">
@else
<span title="Tidak berlaku atau khusus Full Administrator">—</span>
@endif
</td>@endforeach</tr>@endforeach</table>
@endforeach
@foreach(['transaksi'=>App\TradeCatalog::SALES,'laporan'=>App\TradeCatalog::REPORTS] as $group=>$links)
<table><thead><tr><th>{{$group}}</th>@foreach(App\TradeCatalog::RIGHTS as $right)<th>{{$right}}</th>@endforeach</tr></thead>
@foreach($links as $key=>$text)<tr><td>{{$text}}</td>@foreach(App\TradeCatalog::RIGHTS as $right)<td>@if($group==='transaksi'||in_array($right,['lihat','ekspor']))<input type="checkbox" x-model="selected" value="{{$group}}-{{$key}}.{{$right}}">@endif</td>@endforeach</tr>@endforeach</table>
@endforeach</div>
<div x-show="dialog==='image'" ><template x-if="target.photo"><img class="max-h-60" :src="'/foto/'+target.id" alt="Foto barang"></template><p x-show="!target.photo">Belum ada foto</p><input x-show="can('ubah')" type="file" x-ref="photo" accept="image/png,image/jpeg" @change="file=$event.target.files[0]"></div>
<div x-show="dialog==='import'"><p x-text="batch.length+' baris siap diimpor'+(importMessage?' dari '+importMessage:'')+'. Barang dengan kode yang sudah ada akan diperbarui. Stok barang lama tidak berubah.'"></p><p x-show="batch.length>50" class="text-sm">Pratinjau menampilkan 50 baris pertama. Semua baris akan diproses.</p><div class="scroll max-h-72"><table><thead><tr><template x-for="key in importKeys" :key="key"><th x-text="label(key)"></th></template></tr></thead><tbody><template x-for="(row,index) in batch.slice(0,50)" :key="index"><tr><template x-for="key in importKeys" :key="key"><td x-text="row[key]??'—'"></td></template></tr></template></tbody></table></div></div>
<div class="flex gap-2 mt-4"><button class="gray" autofocus @click="$refs.modal.close()">Batal</button>
<button class="red" x-show="dialog==='delete'" @click="send({op:'delete',id:target.id,revision:target.revision})">Hapus</button>
<button class="green" x-show="dialog==='toggle'" @click="send({op:'toggle',id:target.id,revision:target.revision})" x-text="target.active?'Disable':'Enable'"></button>
<button class="green" x-show="dialog==='permissions'" @click="send({op:'permissions',id:target.id,permissions:selected})">Simpan</button>
<button class="green" x-show="dialog==='import'" @click="send({op:'import',items:batch,token:requestId})">Konfirmasi Impor</button>
<button class="green" x-show="dialog==='image'&&can('ubah')&&(file||target.photo)" @click="upload" x-text="file?'Simpan Foto':'Hapus Foto'"></button>
</div></div></dialog></main><footer>Copyright © {{date('Y')}} APLIKASI TOKO <span>Master Data</span></footer></div></body></html>
