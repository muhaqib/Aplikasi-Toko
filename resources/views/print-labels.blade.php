<div class="layout product">
<section class="panel no-print">
<h2><i class="fa-solid fa-list"></i> Pilih {{$kind==='member'?'Member':'Barang'}}</h2>
<div class="pad">
<div class="tools"><input type="search" placeholder="Cari nama atau kode" aria-label="Cari nama atau kode" x-model="query" @input="page=1"><button class="gray" @click="picked={}">Reset</button></div>
<div class="scroll"><table><thead><tr><th>Kode</th><th>Nama</th><th>Jumlah cetak</th></tr></thead><tbody>
<template x-for="r in filtered.slice((page-1)*limit,page*limit)" :key="r.code"><tr>
<td x-text="r.code"></td><td x-text="r.name"></td>
<td><input type="number" min="0" max="100" placeholder="0" class="!w-20" :aria-label="'Jumlah '+r.name" x-model.number="picked['code-'+r.code]"></td>
</tr></template>
<tr x-show="!filtered.length"><td colspan="3">Data tidak ditemukan.</td></tr>
</tbody></table></div>
<div class="tools mt-4"><button class="pale" :disabled="page<=1" @click="page--">Previous</button><span x-text="page+' / '+Math.max(1,Math.ceil(filtered.length/limit))"></span><button class="pale" :disabled="page*limit>=filtered.length" @click="page++">Next</button></div>
</div></section>
<section class="panel label-preview"><h2 class="no-print"><i class="fa-solid fa-print"></i> Pratinjau
@if(in_array('ekspor',$rights))<button class="green ml-auto" @click="window.print()" :disabled="!labels.length||labels.length>300">Cetak</button>@endif</h2>
<p class="pad no-print" x-text="!labels.length?'Masukkan jumlah cetak, maksimal 100 per kode.':labels.length>300?'Maksimal 300 per pencetakan.':labels.length+' lembar · Gunakan skala 100% saat mencetak.'"></p>
<div class="label-sheet" x-show="labels.length<=300">
<template x-for="(r,i) in labels" :key="i+'-'+r.code">
<article class="label-item label-{{$kind}}">
@if($kind==='member')<div class="card-heading"><strong x-text="receipt.name"></strong><span>MEMBER</span></div>@endif
<strong x-text="r.name"></strong>
@if($kind==='pricetag')<b x-text="'Rp '+Number(r.price).toLocaleString('id-ID')"></b>@endif
<svg x-init="draw($el,r.code)" :aria-label="r.code"></svg><small x-text="r.code"></small>
</article>
</template></div></section></div>
