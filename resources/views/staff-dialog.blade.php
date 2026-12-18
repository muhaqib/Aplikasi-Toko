<dialog x-ref="popup" @close="if(dialog==='attendance')reset();dialog='';errors={}">
    <h2><span x-text="dialog==='schedule'?'Jadwal Kerja':dialog==='attendance'?'Catat Absensi':type==='kasbon'?'Rincian Kasbon':'Slip Gaji'"></span><button class="ml-auto" @click="$refs.popup.close()">× Tutup</button></h2>
    <div class="pad">
    <p role="alert" x-text="Object.values(errors).flat().join(' ')"></p>
    @if($type==='pegawai')
    <form @submit.prevent="send('schedule',current)">
        <strong x-text="current?.name"></strong>
        <template x-for="(r,i) in plan" :key="r.day"><div class="grid grid-cols-3 gap-3 my-3">
            <label><input type="checkbox" x-model="r.on" :disabled="!can('ubah')"> <span x-text="weekdays[i]"></span></label>
            <input type="time" aria-label="Datang" x-model="r.start" :disabled="!r.on||!can('ubah')" required>
            <input type="time" aria-label="Pulang" x-model="r.end" :disabled="!r.on||!can('ubah')" required>
        </div></template>
        <button class="green" x-show="can('ubah')" :disabled="busy">Simpan Jadwal</button>
    </form>
    @elseif($type==='absensi')
    <form @submit.prevent="send()">
        <strong x-text="selected?.name"></strong>
        <label>Tanggal<input type="date" x-model="form.day" @change="$nextTick(()=>scheduleTimes())" required :max="date"></label>
        <div class="grid grid-cols-2 gap-3"><label>Datang<input type="time" x-model="form.start" required></label>
        <label>Pulang<input type="time" x-model="form.end" required></label></div>
        <button class="green" :disabled="busy">Simpan Absensi</button>
    </form>
    @elseif($type==='gaji')
    <template x-if="current"><div>
        <div class="salary-slip">
            <h3 class="text-center font-bold">{{config('app.name')}} · SLIP GAJI</h3>
            <div class="flex justify-between my-3"><b x-text="current.person+' · '+current.staffCode"></b><span x-text="current.month"></span></div>
            <p x-text="current.code+' · '+dateText(current.time)"></p>
            <table><tbody>
                <template x-for="(v,k) in current.breakdown"><tr><td x-text="k"></td><td class="text-right" x-text="fmt(v)"></td></tr></template>
                <tr><td>Potongan kasbon</td><td class="text-right" x-text="fmt(-current.deduct)"></td></tr>
                <tr><th>Gaji diterima</th><th class="text-right" x-text="'Rp '+fmt(current.amount)"></th></tr>
            </tbody></table>
            <p class="mt-4" x-text="'Sumber · '+current.fund+' — Petugas · '+current.operator"></p>
        </div>
        <button class="green mt-4" x-show="can('ekspor')" @click="window.print()">Cetak Slip</button>
    </div></template>
    @elseif($type==='kasbon')
    <template x-if="current"><div>
        <p x-text="current.code+' · '+current.person"></p>
        <b x-text="'Sisa Rp '+fmt(current.remaining)"></b>
        <template x-for="entry in current.payments"><p x-text="dateText(entry.created_at)+' · '+entry.number+' · '+entry.operator+' · Rp '+fmt(entry.amount)"></p></template>
        <form class="mt-4" x-show="current.remaining&&can('ubah')" @submit.prevent="send('pay',current)">
            <label>Nominal cicilan<input required type="number" min="1" :max="current.remaining" x-model.number="payment"></label>
            <label>Masuk ke<select x-model="source"><option>Brankas</option><option>Bank</option><option>Kasir</option></select></label>
            <button class="green" :disabled="busy">Bayar kasbon</button>
        </form>
    </div></template>
    @endif
    </div>
</dialog>
