<div class="panel"><h2><i class="fa-solid fa-right-left"></i><span x-text="direction==='in'?'Transfer Stok Barang dari Gudang':'Tarik Stok ke Gudang'"></span></h2>
<form class="pad" @submit.prevent="move">
<div class="fields">
<label class="col-span-6">Kode Barang<select x-model="product" @change="lot=''" required x-ref="product"><option value="">Pilih Barang</option><template x-for="r in rows.filter(r=>lots.some(l=>l.product==r.id))"><option :value="r.id" x-text="r.code+' · '+r.name"></option></template></select></label>
<label class="col-span-6">Lot Number Stok<select x-model="lot" required><option value="">Pilih Lot Number</option><template x-for="b in available" :key="b.id"><option :value="b.id" x-text="b.lot+' · sisa '+fmt(b[direction==='in'?'warehouse':'shelf'])"></option></template></select></label>
@foreach(['jenis'=>'Jenis Barang','supplier'=>'Supplier','cost'=>'Harga Beli','price'=>'Harga Jual'] as $key=>$label)
<label class="col-span-6">{{$label}}<input readonly :value="chosen?display(chosen,'{{$key}}'):''" placeholder="{{strtolower($label)}}"></label>
@endforeach
<label class="col-span-4">Jumlah Stok<input type="number" step=".001" min=".001" required placeholder="stok" x-model="amount"></label>
@foreach(['discount'=>'Potongan Member (%)','tax'=>'Pajak Penjualan (%)'] as $key=>$label)
<label class="col-span-4">{{$label}}<input readonly :value="chosen?display(chosen,'{{$key}}'):''"></label>
@endforeach
</div><button class="green" :disabled="!balance||busy||amount<=0" x-text="direction==='in'?'Transfer ke stok siap jual':'Tarik stok ke gudang'"></button></form></div>
<div class="layout product">
@foreach(['in'=>['Ambil Stok dari Gudang','Gudang','blue'],'out'=>['Tarik Stok ke Gudang','Rak Siap Jual','yellow']] as $dir=>$a)
<div class="panel"><h2><i class="fa-solid fa-right-left"></i>{{$a[0]}}</h2><div class="pad"><button class="{{$a[2]}} w-full" @click="direction='{{$dir}}';lot='';amount='';$refs.product.focus()"><i class="fa-solid fa-search"></i>Pilih Barang di {{$a[1]}}</button></div></div>
@endforeach
</div>
