@php
$graphTitle=['barang'=>'Grafik Penjualan Barang','bulan'=>'Grafik Total Penjualan/bulan','tahun'=>'Grafik Total Penjualan/tahun'][$kind];
$axis=['barang'=>'Nama Barang','bulan'=>'Tahun – Bulan','tahun'=>'Tahun'][$kind];
@endphp
<section class="panel">
    <h2><i class="fa-regular fa-calendar"></i> Data Grafik
        <div class="ml-auto flex gap-2 items-center no-print">
            <select class="!w-auto" x-model="metric" aria-label="Ukuran penjualan"><option value="qty">Jumlah terjual</option><option value="sales">Omzet bersih (Rp)</option></select>
            <button class="pale" @click="chartData=!chartData"><i class="fa-solid fa-filter"></i> Filter</button>
        </div>
    </h2>
    <div class="pad">
        <form class="tools no-print" x-show="chartData" @submit.prevent="filterGraph">
            <label>Dari<input type="date" x-model="filter.from"></label>
            <label>Sampai<input type="date" x-model="filter.to"></label>
            <button class="green">Terapkan</button>
            <button type="button" class="gray" @click="resetGraph">Reset</button>
            <button type="button" class="cyan" x-show="can('ekspor')" @click="exportData('xlsx')">Excel</button>
            @if($kind==='barang')<input type="search" aria-label="Cari barang" placeholder="Nama atau kode" x-model.debounce.250ms="query">@endif
        </form>
        <p role="alert" x-text="filterError"></p>
        <figure class="sales-figure" aria-label="{{$graphTitle}}">
            <figcaption>{{$graphTitle}}</figcaption>
            @if(!empty($cfg['filter']['from'])||!empty($cfg['filter']['to']))
                <p class="text-center">{{$cfg['filter']['from']??'Awal'}} — {{$cfg['filter']['to']??'Sekarang'}}</p>
            @endif
            <div class="chart-area">
                <div class="chart-axis" x-text="metric==='qty'?'Jumlah terjual':'Omzet bersih (Rp)'"></div>
                <template x-for="tick in scale.ticks" :key="tick">
                    <div class="chart-rule" :class="{'chart-zero':tick===0}" :style="{bottom:((tick-scale.min)/scale.range*100)+'%'}"><span x-text="compact(tick)"></span></div>
                </template>
                <div class="bar-series">
                    <template x-for="(bar,i) in bars" :key="i">
                        <button class="bar-track" @mouseenter="hover=i" @mouseleave="hover=null" @focus="hover=i" @blur="hover=null" @click="hover=i"
                          :aria-label="bar.label+' '+fmt(bar.value)">
                            <span :class="{'bar-dim':hover!==null&&hover!==i}" :style="{height:bar.height,bottom:bar.bottom,backgroundColor:bar.color}"></span>
                        </button>
                    </template>
                </div>
                <p class="chart-tip" role="status" x-show="hover!==null&&bars[hover]" x-text="bars[hover]?.label+' · '+(metric==='sales'?'Rp ':'')+fmt(bars[hover]?.value)"></p>
                <p class="chart-empty" x-show="!bars.length" x-text="query?'Barang tidak ditemukan':'Belum ada transaksi penjualan pada periode ini.'"></p>
            </div>
            <p class="text-center">{{$axis}}</p>
            <div class="chart-key" x-show="bars.length">
                <template x-for="(bar,i) in bars" :key="i"><button @mouseenter="hover=i" @focus="hover=i" @mouseleave="hover=null" @blur="hover=null" @click="hover=i">
                    <i :style="{backgroundColor:bar.color}"></i><span x-text="bar.label"></span>
                </button></template>
            </div>
        </figure>
        <details class="mt-5"><summary>Rincian penjualan setelah retur</summary>
        <div class="scroll"><table><thead><tr><th>{{$axis}}</th><th>Jumlah terjual</th><th>Omzet bersih (Rp)</th></tr></thead>
        <tbody><template x-for="(r,i) in visible" :key="i"><tr><td x-text="r.label+(r.code?' · '+r.code:'')"></td><td x-text="fmt(r.qty)"></td><td x-text="fmt(r.sales)"></td></tr></template></tbody></table></div></details>
    </div>
</section>
@include('operations-pages')
