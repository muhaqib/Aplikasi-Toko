<section class="panel" id="ops-editor" x-show="can('buat')||can('ubah')">
    <h2><i class="fa-solid fa-plus"></i> Tambah/Ubah {{$title}}</h2>
    <form class="pad" @input="dirty=true" @submit.prevent="send()">
        @if($type==='gaji')<div class="layout"><div>@endif
        @if(in_array($type,['pegawai','biaya','kasbon','gaji']))
            <label>{{['pegawai'=>'ID Karyawan','biaya'=>'Kode Biaya','kasbon'=>'Kode Kasbon','gaji'=>'No. Slip'][$type]}}
                <input readonly :value="form.code||'Otomatis saat disimpan'">
            </label>
        @endif
        @if(in_array($type,['pegawai','jabatan','jenis','akun']))
            <label>{{$type==='pegawai'?'Nama Karyawan':$title}}<input type="text" maxlength="125" x-model="form.name" placeholder="masukkan {{strtolower($type==='pegawai'?'nama karyawan':$title)}}" required></label>
        @endif
        @if($type==='aktiva')
            <label>Jenis Aktiva Tetap<input x-model="form.name" placeholder="masukkan jenis aktiva tetap" required maxlength="125"></label>
            <label>Harga Tetap<input type="number" min="1" x-model.number="form.amount" required></label>
        @elseif($type==='susut')
            <label>Kode Nilai Aktiva Tetap<input readonly :value="form.code||'Otomatis saat disimpan'"></label>
            <label>Jenis Aktiva Tetap<select required x-model="form.category"><option value="">Pilih Jenis Aktiva Tetap</option><template x-for="a in lists.jenis"><option :value="a.id" x-text="a.name"></option></template></select></label>
            <a href="/aktiva/jenis" x-show="!lists.jenis.length" class="blue">Tambah Jenis Aktiva Tetap</a>
            <label>Keterangan<textarea required x-model="form.note" placeholder="masukkan keterangan nilai aktiva tetap"></textarea></label>
            <label>Nominal Penyusutan<input type="number" min="1" x-model.number="form.amount" required></label>
        @elseif($type==='jabatan')
            <label>Tunjangan Jabatan<input type="number" min="0" x-model.number="form.allowance" required></label>
        @elseif($type==='akun')
            <label>Akun Jenis<select x-model="form.type"><option>Penghasilan</option><option>Potongan</option></select></label>
            <label>Nominal Default<input type="number" min="0" x-model.number="form.amount" required></label>
        @elseif($type==='pegawai')
            <label>Jenis Kelamin<select x-model="form.gender"><option>Laki-Laki</option><option>Perempuan</option></select></label>
            <label>Jabatan<select x-model="form.category" required><option value="">Pilih Jabatan</option>
                <template x-for="c in lists.jobs"><option :value="c.id" x-text="c.name"></option></template></select>
            </label>
            <a class="blue mb-3" x-show="!lists.jobs.length" href="/karyawan/jabatan">Tambah Jabatan Karyawan</a>
            <label>Tempat Lahir<input x-model="form.birthplace" placeholder="masukkan tempat lahir"></label>
            <label>Tanggal Lahir<input type="date" :max="date" x-model="form.birthdate"></label>
            <label>Alamat<textarea x-model="form.address" placeholder="masukkan alamat karyawan"></textarea></label>
            <label>No. Handphone<input type="tel" x-model="form.phone" placeholder="masukkan no.handphone"></label>
            @foreach(['base'=>'Gaji Pokok','transport'=>'Uang Transport perhari','meal'=>'Uang Makan perhari'] as $k=>$label)
                <label>{{$label}}<input type="number" min="0" required x-model.number="form.{{$k}}"></label>
            @endforeach
        @elseif($type==='biaya')
            <label>Jenis Biaya<select x-model="form.category" required><option value="">Pilih Jenis Biaya</option>
                <template x-for="c in lists.jenis"><option :value="c.id" x-text="c.name"></option></template>
            </select></label>
            <a class="blue mb-3" href="/biaya/jenis" x-show="!lists.jenis.length">Tambah Jenis Biaya</a>
            <label>Keterangan<textarea x-model="form.note" placeholder="masukkan keterangan biaya" required></textarea></label>
            <label>Nominal<input x-model.number="form.amount" type="number" min="1" required></label>
            <label>Pembayaran<select x-model="form.method" @change="form.fund=$event.target.value==='Transfer'?'Bank':'Brankas'"><option>Cash</option><option>Transfer</option></select></label>
            <label>Dari<select x-model="form.fund"><option value="Kasir" :disabled="form.method==='Transfer'">Kasir</option><option :disabled="form.method==='Transfer'">Brankas</option><option :disabled="form.method==='Cash'">Bank</option></select></label>
        @elseif(in_array($type,['gaji','kasbon']))
            @if($type==='gaji')
                <label>Bulan Gaji<input type="month" x-model="form.month" required></label>
            @endif
            <label>Karyawan<select x-model="form.employee" required><option value="">Pilih Karyawan</option><template x-for="p in people"><option :value="p.id" x-text="p.name+' · '+p.code"></option></template></select></label>
            <a class="blue mb-3" x-show="!people.length" href="/karyawan/data">Tambah Data Karyawan</a>
            @if($type==='kasbon')
                <label>Tanggal Kasbon<input type="date" :max="date" x-model="form.day" required></label>
                <label>Total Nominal<input type="number" min="1" x-model.number="form.amount" required></label>
            @endif
            <label>{{$type==='gaji'?'Sumber Gaji':'Dari'}}<select x-model="form.fund"><option>Kasir</option><option>Brankas</option><option>Bank</option></select></label>
        @endif
        @if($type==='gaji')
            </div>
            <div>
                <b>Akun Gaji</b>
                <p x-show="!salary">Pilih bulan dan karyawan terlebih dahulu untuk memunculkan daftar akun gaji.</p>
                <template x-if="salary"><div class="mt-3">
                    <div class="notice">
                        <strong x-text="salary.count+' hari hadir'"></strong>
                        @foreach(['base'=>'Gaji pokok','allowance'=>'Tunjangan jabatan','transport'=>'Uang transport','meal'=>'Uang makan'] as $key=>$name)
                        <div class="flex justify-between"><span>{{$name}}</span><span x-text="'Rp '+fmt(salary.{{$key}})"></span></div>
                        @endforeach
                    </div>
                    <div class="grid sm:grid-cols-2 gap-x-4">
                        <template x-for="a in lists.accounts" :key="a.id"><label><span x-text="a.name+' · '+a.type"></span><input type="number" min="0" x-model.number="form.components[a.id]" required></label></template>
                    </div>
                    <label>Potongan kasbon <small x-text="'(sisa Rp '+fmt(salary.loan)+')'"></small><input type="number" min="0" :max="salary.loan" x-model.number="form.deduct" required></label>
                    <p class="text-xl text-right mb-4">Gaji diterima <b x-text="'Rp '+fmt(salary.net)"></b></p>
                </div></template>
            </div></div>
        @endif
        <div @class(['flex','gap-2','justify-end'=>$type==='gaji'])>
            <button class="green" :disabled="busy||!can(form.id?'ubah':'buat')||(type==='gaji'&&(!salary||salary.net<0))" x-text="busy?'Menyimpan…':'Simpan Data'"></button>
            <button type="button" class="gray" x-show="form.id||dirty" @click="reset">Batal</button>
        </div>
    </form>
</section>
