<div class="tools mt-4">
    @if($area!=='grafik')
    <span x-text="'Showing '+(filtered.length?(page-1)*limit+1:0)+' to '+Math.min(page*limit,filtered.length)+' of '+filtered.length+' entries'"></span>
    @endif
    <div class="pages" x-show="type!=='grafik'||pages>1">
        <button :disabled="page===1" @click="page--" aria-label="Halaman sebelumnya">{{$area==='grafik'?'‹':'Previous'}}</button>
        <template x-for="(n,i) in numbers" :key="i"><button :disabled="n==='…'" :class="{blue:n===page}" @click="page=n" x-text="n"></button></template>
        <button :disabled="page>=pages" @click="page++" aria-label="Halaman berikutnya">{{$area==='grafik'?'›':'Next'}}</button>
    </div>
</div>
