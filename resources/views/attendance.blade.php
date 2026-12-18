<section class="panel">
<h2>+ Detail Absensi</h2>
<div class="pad">
    <div class="grid grid-cols-2 gap-3">
        <select aria-label="Bulan" :value="month.slice(5)" @change="month=month.slice(0,5)+$event.target.value">
            @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $i=>$label)
            <option value="{{sprintf('%02d',$i+1)}}">{{$label}}</option>
            @endforeach
        </select>
        <input aria-label="Tahun" type="number" min="1900" max="9999" :value="month.slice(0,4)" @change="if($event.target.checkValidity()&&$event.target.value)month=$event.target.value+month.slice(4)">
    </div>
    <p class="text-center my-6 uppercase">Absensi Karyawan<br><span x-text="new Date(month+'-01T12:00').toLocaleDateString('id-ID',{month:'long',year:'numeric'})"></span></p>
    <template x-if="selected"><div>
        <div class="flex justify-between mb-2"><span x-text="selected.code"></span><b x-text="selected.name"></b></div>
        <div class="scroll"><table class="attendance-table"><thead><tr><th>Tgl.</th><th>Datang</th><th>Pulang</th><th>Jam</th><th class="no-print"></th></tr></thead>
        <tbody><template x-for="r in attendance" :key="r.id"><tr>
            <td x-text="r.day.slice(8)"></td><td x-text="r.start"></td><td x-text="r.end"></td><td x-text="fmt(r.minutes/60)"></td>
            <td class="no-print"><div class="grouped"><button x-show="can('ubah')" class="yellow" title="Ubah" @click="edit(r)"><i class="fa-solid fa-pen"></i></button>
            <button x-show="can('hapus')" class="red" title="Hapus" @click="send('delete',r)"><i class="fa-solid fa-trash"></i></button></div></td>
        </tr></template>
        <tr x-show="!attendance.length"><td colspan="5" class="text-center">Belum ada data absensi bulan ini.</td></tr>
        </tbody>
        <tfoot><tr><th colspan="2">Total jam</th><td colspan="3" x-text="Math.floor(minutes/60)+' jam '+minutes%60+' menit'"></td></tr></tfoot></table></div>
        <button class="green mt-4" x-show="can('buat')" @click="newAttendance">+ Catat Absensi</button>
    </div></template>
    <p x-show="!selected">Daftarkan karyawan terlebih dahulu.</p>
</div>
</section>
