<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{$title}} · Aplikasi Toko</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
@include('shell')
<main class="page operations" x-data="operations({{ Js::from($cfg) }})" @beforeunload.window.capture="if(dirty){$event.preventDefault();$event.returnValue=''}">
    <div class="heading"><h1 tabindex="-1">{{$title}}</h1><a href="/">Dashboard</a></div>
    <div class="alert alert-success mb-3" role="status" x-show="success" x-text="success"></div>
    <p role="alert" class="mb-2" x-show="Object.keys(errors).length" x-text="Object.values(errors).flat().join(' ')"></p>
    @if($area==='grafik')
        @include('sales-chart')
    @else
        @if($type==='kasbon')
        <div class="summary-grid">
        @foreach(['Total Semua Kasbon','Total Sudah Dibayar','Total Sisa Kasbon'] as $index=>$caption)
            <div class="panel metric"><i class="fa-solid fa-money-bill {{['yellow','cyan','green'][$index]}}"></i>
            <div>{{strtoupper($caption)}}<b x-text="'Rp. '+fmt(loanTotals[{{$index}}])"></b></div></div>
        @endforeach
        </div>
        @endif
        <div @class(['layout'=>$type!=='gaji'])>
            <div class="forms">
            @if($type==='absensi')
                @include('attendance')
            @else
                @include('operations-form')
            @endif
            </div>
            <section class="panel">
                <h2><i class="fa-regular fa-calendar"></i> List {{$title}}
                @if(in_array($type,['biaya','susut']))
                <select class="ml-auto !w-auto !max-w-60" aria-label="Filter jenis biaya" x-model="category">
                    <option value="">Filter By: Jenis {{$type==='susut'?'Aktiva Tetap':'Biaya'}}</option>
                    <template x-for="c in lists.jenis"><option :value="c.id" x-text="c.name"></option></template>
                </select>
                @endif
                </h2>
                <div class="pad">
                    <div class="tools">
                        <div class="flex items-center gap-1">Show <select aria-label="Jumlah baris" x-model.number="limit"><option>10</option><option>25</option><option>50</option><option>100</option></select> entries</div>
                        <div class="grouped" x-show="can('ekspor')">
                            <button class="pale" @click="exportData('csv')">CSV</button><button class="yellow" @click="exportData('print')" title="Simpan sebagai PDF lewat dialog cetak">PDF</button>
                            <button class="green" @click="exportData('xlsx')">Excel</button><button class="cyan" @click="exportData('print')">Print</button>
                        </div>
                        <div class="flex items-center gap-2">Search: <input type="search" aria-label="Cari data" x-model.debounce.250ms="query"></div>
                    </div>
                    <div class="scroll"><table>
                        <thead><tr><th class="no-print">#</th>
                            <template x-for="(label,k) in fields" :key="k"><th><button @click="ascending=sort!==k||!ascending;sort=k;page=1"><span x-text="label"></span><i class="fa-solid" :class="sort===k?(ascending?'fa-sort-up':'fa-sort-down'):'fa-sort'"></i></button></th></template>
                        </tr></thead>
                        <tbody>
                        <template x-for="r in visible" :key="r.id"><tr>
                            <td class="no-print"><div class="grouped">
                            @if($type==='absensi')
                                <button class="cyan" @click="choose(r)"><i class="fa-solid fa-expand"></i> Absensi</button>
                            @else
                                @if($type==='pegawai')
                                <button class="green" @click="showDialog('schedule',r)"><i class="fa-regular fa-calendar"></i>Jadwal</button>
                                @elseif($type==='gaji')
                                <button class="green" @click="choose(r)"><i class="fa-solid fa-file"></i>Slip</button>
                                @elseif($type==='kasbon')
                                <button class="cyan" @click="choose(r)" x-text="r.remaining&&can('ubah')?'Bayar':'Detail'"></button>
                                @endif
                                <button class="yellow" x-show="can('ubah')&&(type!=='kasbon'||r.remaining===r.amount)" @click="edit(r)"><i class="fa-solid fa-pen"></i>Ubah</button>
                                <button class="red" x-show="can('hapus')&&(type!=='kasbon'||r.remaining===r.amount)" :disabled="busy" @click="send('delete',r)"><i class="fa-solid fa-trash"></i>Hapus</button>
                            @endif
                            </div></td>
                            <template x-for="(label,k) in fields" :key="k"><td x-text="cell(r,k)"></td></template>
                        </tr></template>
                        <tr x-show="!filtered.length"><td colspan="15" class="text-center" x-text="query||category?'Data tidak ditemukan':'No data available in table'"></td></tr>
                        </tbody>
                        @if($type==='kasbon')
                        <tfoot><tr><th class="no-print"></th><th colspan="2" class="text-right">Total</th><th x-text="fmt(loanTotals[0])"></th><th x-text="fmt(loanTotals[2])"></th><th></th></tr></tfoot>
                        @endif
                    </table></div>
                    @include('operations-pages')
                </div>
            </section>
        </div>
        @include('staff-dialog')
    @endif
</main>
<footer>Copyright © {{date('Y')}} APLIKASI TOKO <span>{{['aktiva'=>'Aktiva Tetap','grafik'=>'Grafik Penjualan','karyawan'=>'Karyawan','biaya'=>'Biaya'][$area]}}</span></footer></div>
</body></html>
