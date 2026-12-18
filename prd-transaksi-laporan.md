# PRD lanjutan POS · Transaksi dan Data Laporan

18 Desember 2026 · Rencana implementasi · Lanjutan [Master Data](prd.md)

## 1. Sasaran dan batas bukti

Kasir bisa membuka kas, memindai barang, menunda belanja, menerima pembayaran dan mencetak struk. Petugas stok bisa menerima pesanan sampai menutup selisih opname. Pemilik toko bisa menelusuri setiap total laporan sampai ke nota, pergerakan persediaan dan pembayaran yang membentuknya.

**Rilis pertama yang dapat dicoba** mencakup Saldo Awal → App Kasir → Simpan Dulu → Transaksi Hold → lanjutkan → bayar tunai → Struk Penjualan → Jurnal Transaksi. Selesaikan alur ini sebelum menambah metode pembayaran. Gunakan transaksi yang sama untuk menguji layar kasir, stok dan laporan.

**Sumber desain.** Ada 23 gambar di [screennshoot_lanjut](screennshoot_lanjut/). Tautan waktu pada indeks membuka gambar asli. Dari 34 menu yang terbaca, 23 memiliki tampilan dan 11 hanya mempunyai label sidebar. Nomor mengikuti urutan menu yang terlihat, termasuk bagian sidebar yang digulir. Urutan akhir setelah potongan gambar perlu diperiksa lagi.

- **Gambar** berarti tata letak, teks, tombol dan kolom yang tampak menjadi acuan. Interaksi sesudah klik, perhitungan yang tidak ditampilkan, hak akses dan ukuran responsif adalah usulan.
- **Menu saja** berarti seluruh isi halaman masih usulan. Buat purwarupa dan cocokkan dengan gambar tambahan sebelum menyatakan desain final.
- Potongan hitam, jeda putih di luar aplikasi, thumbnail sistem dan header yang menutupi isi pada tangkapan panjang diabaikan. Gunakan identitas toko dari konfigurasi dan data sintetis. Gambar asli memuat identitas, alamat serta nomor transaksi dan tidak disajikan sebagai aset publik.

## 2. Indeks desain dan urutan sidebar

| ID | Menu | Bukti visual | Fokus tampilan | Tahap |
|---|---|---|---|---|
| T01 | App Kasir | [09.31.13](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.31.13.png) | Ringkasan, pemindai, keranjang, panel hijau | B |
| T02 | Order/Pembelian | [09.31.35](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.31.35.png) | Pemesanan, Surat PO, input tunggal dan massal | D |
| T03 | Saldo Awal | [09.32.16](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.32.16.png) | Form dan daftar kosong | B |
| T04 | Transaksi Lain | [09.32.32](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.32.32.png) | Form arus kas dan riwayat | C |
| T05 | Tagihan Supplier | [09.32.37](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.32.37.png) | Tiga total, faktur dan sisa | D |
| T06 | Tagihan Penjualan | [09.32.48](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.32.48.png) | Piutang per nota dan member | C |
| T07 | Retur Penjualan | [09.33.12](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.33.12.png) | Cari invoice, kelompok struk | E |
| T08 | Kas Brankas | [09.33.49](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.33.49.png) | Keluar, masuk, total dan referensi | C |
| T09 | Rekening Bank | [09.34.00](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.34.00.png) | Ringkasan dan mutasi rekening | C |
| T10 | Tagihan Lain | [09.34.07](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.34.07.png) | Tagihan berdasarkan jenis | D |
| T11 | Transaksi Hold | [09.34.16](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.34.16.png) | Detail dan daftar keranjang | B |
| T12 | Transfer Stok | [09.34.25](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.34.25.png) | Detail kiri dan kiriman DC kanan | E |
| T13 | Request Transfer | Menu saja | Permintaan stok ke DC | E |
| T14 | Stok Opname | [09.34.53](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.34.53.png) | Sesi hitung dan status selesai | E |
| T15 | Retur Pembelian / Transfer | [09.35.02](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.35.02.png) | Pilih tipe dan tempel data lot | E |
| T16 | Ongkos Kirim | [09.35.25](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.35.25.png) | Form pengiriman dan surat jalan | E |
| T17 | Hapus Cart | [09.35.35](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.35.35.png) | Pengawasan keranjang per kasir | B |
| T18 | Input PIN | Menu saja | Tujuan PIN perlu dikonfirmasi | G |
| T19 | Kinerja Pelanggan | [09.36.29](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.36.29.png) | Jumlah pembeli dan rasio harian | F |
| T20 | Promo DPC | Menu saja | Definisi DPC belum terlihat | G |
| T21 | Rekap PO | [09.36.48](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.36.48.png) | Saran kebutuhan, draf dan pengiriman DC | F |
| L01 | Jurnal Transaksi | [09.37.13](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.37.13.png) | Uang kasir, penjualan harian dan rincian | B–F |
| L02 | Struk Penjualan | [09.37.48](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.37.48.png) | Pratinjau struk dan daftar nota | B |
| L03 | Dana Transfer | [09.38.09](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.38.09.png) | Empat kartu periode dan transfer masuk | C |
| L04 | Jurnal Penjualan | [09.38.14](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.38.14.png) | Filter barang dan margin | F |
| L05 | Laporan Laba Rugi | [09.38.38](screennshoot_lanjut/Screenshot%202026-12-18%20at%2009.38.38.png) | Laporan bertingkat per periode | F |
| L06 | Rincian Laporan | Menu saja | Penelusuran dokumen | G |
| L07 | Neraca | Menu saja | Saldo per tanggal | G |
| L08 | Laporan Kasir | Menu saja | Rekonsiliasi per sesi | G |
| L09 | Laporan Moving | Menu saja | Pergerakan barang | G |
| L10 | Penjualan Perlantai | Menu saja | Agregasi lokasi | G |
| L11 | Laporan Tenant | Menu saja | Ringkasan tenant | G |
| L12 | Laporan NFC | Menu saja | Mutasi dan saldo kartu | G |
| L13 | Laporan Bagi Hasil | Menu saja | Dasar pembagian dan alokasi | G |

## 3. Perilaku antarmuka bersama

### Navigasi, tata letak dan gerak

1. Tambahkan folder **Transaksi** lalu **Data Laporan** setelah Master Data. Gunakan ikon dokumen dan printer, folder aktif hijau serta anak menu abu terang dengan ikon centang. Pertahankan profil, lonceng peringatan, hamburger dan akun. Grafik Penjualan serta menu lain di bawah Data Laporan berada di luar rencana ini.
2. Gunakan kerangka Blade dan Alpine.js yang sudah ada. Perluas `resources/js/navigation.js` yang sekarang menangani `/master/` dan `/` agar menerima `/transaksi/` dan `/laporan/`. Saat menu berubah, ganti hanya isi `main.page`. Pertahankan elemen sidebar, posisi gulir, header, status ciut dan fokus. Perbarui judul, URL, penanda aktif, badge stok dan riwayat Back/Forward. Buka grup tujuan bila perlu. Pada ponsel tutup drawer setelah berhasil.
3. Pertahankan indikator atas setelah 150 ms, transisi konten 200 ms, dialog 150 ms dan preferensi pengurangan gerak. Animasi layar penuh hanya saat login. Jangan mengosongkan layar lama selama menunggu. Abaikan respons terdahulu jika pengguna cepat berganti menu. Saat gagal, kembalikan interaksi pada halaman aktif dengan tombol Coba lagi.
4. Gunakan acuan desktop 1440 × 811 CSS px, sidebar 250 px, header 57 px, jarak antarkartu 15 px, isi kartu 20 px, input 38 px serta judul 28 px. Ikuti warna, font dan fokus keyboard di PRD awal. Pola **4/8** berarti form atau pratinjau di kiri dan tabel kanan. **3/9** untuk filter sempit. **12** untuk kartu selebar area isi. Pertahankan urutan vertikal gambar panjang.
5. Di bawah 992 px susun kartu vertikal. Di bawah 768 px ubah filter menjadi panel lipat, pertahankan nominal dan tombol bayar terlihat di bawah tanpa menimpa isi. Target sentuh minimum 44 px. Tabel lebar bergulir di dalam kartu. Nominal tidak terpotong. Cetak hanya dokumen terpilih.

### Komponen dan keadaan

| Komponen | Spesifikasi |
|---|---|
| Kartu | Header kapital dengan ikon, garis tipis dan minus bila terlihat. Lipat tanpa membuang isian. Bidang otomatis berwarna abu muda dan hanya baca |
| Ringkasan | Ikon kiri, label kapital, nominal tebal. Pertahankan urutan tiap layar. Angka negatif tetap bertanda dan diberi penjelasan |
| Tabel standar | Show 10 entries, urut, Search, zebra, jumlah data, Previous, nomor halaman dan Next. CSV netral, PDF kuning, Excel hijau, Print toska. Show/Hide hanya pada layar yang menampilkannya |
| Tabel khusus | Ikuti filter dan tombol pada gambar, termasuk halaman tanpa ekspor. Filter berjalan di server dengan jeda 300 ms, Enter langsung. Simpan filter di URL tanpa PIN, ID kartu lengkap atau data pribadi |
| Aksi | Simpan hijau, cari toska, detail biru, ubah kuning, hapus merah. Ikon memiliki nama aksesibel dan tooltip. Dialog konfirmasi mencantumkan dokumen, nominal, konsekuensi dan Batal sebagai fokus awal |
| Umpan balik | Belum ada data, pencarian nihil, akses ditolak, data berubah, jaringan gagal dan proses sedang berlangsung memiliki pesan berbeda. Pertahankan isian nonrahasia. Kunci tombol saat kirim dan umumkan hasil ke pembaca layar |
| Format | Rupiah dengan ribuan titik, kuantitas sampai 3 desimal, tanggal DD/MM/YYYY, jam 24 jam Asia/Jakarta. Simpan kode, barcode dan nomor nota sebagai teks |
| Cetak dan ekspor | Gunakan data saat transaksi disahkan. Sediakan pratinjau, identitas toko, periode dan operator. Ekspor semua hasil terfilter sesuai izin, jangan sertakan tombol, PIN atau rumus spreadsheet dari input pengguna. Bedakan total halaman dan seluruh hasil |

## 4. Penjualan dan kasir

### T01 · App Kasir

| Posisi desktop | Komponen sesuai gambar |
|---|---|
| Atas 4/4/4 | ID member dan kaca pembesar, nama serta poin otomatis. Kartu tengah berisi No. Nota Auto Generate dan Kasir. Kartu kanan memusatkan SUB TOTAL BELANJA dan rincian pengurangan |
| Toolbar penuh | Ikon barcode, masukkan kode produk, cari, tombol hijau berikon dokumen, TRX PPOB toska, scan voucher digital dengan informasi, Wallet ID NFC dan tombol pembaca |
| Kiri 8/12 | Barang dengan kode kecil di atas nama, Harga @, Jumlah dengan pensil kuning, Total, Potongan dan hapus merah. Ruang kosong tetap tersedia untuk daftar panjang |
| Kanan 4/12 | Panel hijau dengan label putih. Urutkan Pajak Struk, Pembayaran, Total Belanja, Diskon, Total Bayar, Bayar, Donasi, Kembali dan Catatan. Akhiri dengan Selesai Belanja biru dan Simpan Dulu abu gelap |

**Alur yang diusulkan**

1. Buka sesi T03, lalu fokus ke barcode. Enter menambah barang aktif sesuai tenant. Pemindaian berulang menaikkan jumlah pada harga dan lot yang kompatibel. Pertahankan fokus setelah tambah, edit dan hapus. Pencarian membuka daftar kode, nama, harga, sisa rak dan satuan. Harga beli hanya untuk pemilik izin.
2. Member bersifat opsional untuk tunai. Cari MD05, tampilkan poin dan evaluasi potongan MD10 serta promo MD14. Tampilkan rincian potongan dan alasan promo gagal. Usulan awal memakai satu potongan member terbesar yang berlaku per baris. Jangan menumpuk diskon tanpa aturan yang disetujui.
3. Kuantitas harus positif. Stok rak terlacak diperiksa saat input dan dikunci saat finalisasi. Barang nonstok tidak mengurangi persediaan. Barang bonus mengurangi stok dengan nilai jual nol dan biaya tetap tercatat.
4. Hitung total baris = harga × jumlah. Total belanja = jumlah baris − potongan baris. Total bayar = total belanja − diskon nota + pajak yang belum termasuk. Pilihan tampilan Pajak Struk tidak boleh mengubah perhitungan. Usulan donasi berasal dari kembalian tunai atas persetujuan pembeli. Kembali = bayar − total bayar − donasi. Saat negatif tampilkan kekurangan dan cegah penyelesaian tunai.
5. **Selesai Belanja** menampilkan ringkasan metode, tagihan dan kembalian. Setelah konfirmasi, simpan nota, pembayaran, mutasi lot, jurnal, promo dan poin yang berlaku sebagai satu kesatuan. Buka pratinjau L02. Jika printer gagal, sediakan Cetak Ulang tanpa membuat nota baru.
6. **Simpan Dulu** menyimpan draf ke T11 dan membersihkan keranjang setelah berhasil. Saat pindah menu dengan cart belum tersimpan, tawarkan Simpan Dulu, Tetap di Kasir atau Buang dengan konfirmasi. Jangan menyimpan PIN. Tombol dokumen, PPOB dan voucher mengikuti posisi acuan. Beri status belum tersedia sampai fungsi dan integrasinya dikonfirmasi.

**Kasus visual.** Tiga baris pada gambar menghasilkan 30.000 × 1 + 8.828 × 1 + 30.000 × 2 = Rp98.828. Dengan diskon dan pajak tambahan nol, bayar Rp100.000 dan donasi Rp172 menghasilkan kembali Rp1.000.

### Metode pembayaran dan dampak

| Metode | Isian dan validasi | Dampak satu kali |
|---|---|---|
| Cash | Bayar, donasi opsional, kembali otomatis | Laci bertambah sebesar uang diterima dikurangi kembali. Pisahkan donasi |
| Transfer | Jenis MD17, referensi, nominal dan konfirmasi penerimaan. Contoh QRIS, EDC dan transfer bank | Masuk T09 dan L03 memakai satu ID pembayaran. Tidak menambah tunai |
| Tempo | Member, nilai cicilan awal bila ada, jatuh tempo dan sisa | Buat T06 untuk sisa. Pelunasan kemudian mengurangi piutang tanpa menambah penjualan |
| Wallet ID NFC | Scan atau ketik ID RFID MD16, periksa member, status, saldo dan PIN. Blokir bila pemilik berbeda dari member terpilih | Debit kartu dengan referensi nota, tampil di L01 dan L12. Tidak mendebit dua kali lewat halaman kartu manual |

Sediakan pilihan satu metode per nota terlebih dahulu, dengan pembayaran awal khusus tempo. Pembayaran campuran umum, jenis NFC eksternal dan integrasi penyedia menunggu keputusan. Bila pembayaran belum pasti, tampilkan status menunggu verifikasi dengan pencarian nomor nota. Jangan membuat tagihan baru saat jaringan terputus.

### T03, T11 dan T17 · Sesi dan keranjang

- **T03 Saldo Awal, 4/8.** Nominal, pilih kasir, Simpan Data. Daftar standar berisi aksi, Tgl., Nominal, Kasir. Awali nominal ≥0, satu sesi terbuka per kasir dan toko. Usulan tutup sesi mencatat kas fisik, selisih, alasan dan setoran T08. Saldo awal tidak menambah omzet.
- **T11 Transaksi Hold, 4/8.** Detail Barang kiri dimulai dengan “Detail akan tampil disini”. Daftar standar kanan berisi Detail, Cart, Hapus, Kode, Tanggal, Member, Pelanggan dengan tombol Nama dan Kasir. Detail menampilkan isi tanpa mengambil alih. Cart memindahkan draf ke kasir setelah memastikan keranjang tidak tertimpa. Cek ulang harga, promo dan stok. Satu hold hanya dapat diklaim sekali. Usulan awal tanpa reservasi stok dan tanpa jurnal.
- **T17 Hapus Cart, 12.** Pilih Kasir di kiri dan Cari data di kanan. Kolom Hapus, Kode, Barang, Qty, Harga, Total, Potongan, Kasir. Hanya untuk baris cart terbuka. Minta alasan dan perbarui layar kasir pemilik. Tolak penghapusan bila nota sudah final atau sedang dibayar.

## 5. Pembelian, persediaan dan distribusi

### T02 · Data Order/Pembelian

- Dua tab sama lebar **Pemesanan / Order** dan **Surat PO**. Tab pertama aktif abu gelap. Isi Surat PO belum terlihat. Usulan pratinjau nomor, supplier, tujuan, barang, jumlah, tanggal dan cetak tanpa menambah stok.
- Kiri 7/12 memuat Kode Pembelian otomatis, Sales, Supplier, Asal Pembayaran dari, Jenis Pembayaran dan Simpan Barang di. Berikutnya Input Multiple Cart dengan Unduh Format Input, area tempel dan Tambah. Input Multiple Checklist mengaktifkan Pilih Barang Checklist sesudah supplier dipilih.
- Kanan 5/12 memuat Kode Barang, Nama Barang/Stok otomatis, Harga Beli, Harga Jual, Jumlah Potongan (Rp.), Jumlah Pajak (%) dan Jumlah Pembelian. Tambah mengisi cart yang sama dengan dua jalur massal. Perlihatkan nomor baris salah sebelum menerima tempelan.
- List Cart selebar halaman. Kiri berisi Barang, Harga Satuan, Jumlah, Pot., Pajak, Total dan aksi. Kanan berisi Total Order, Diskon, Total Bayar, Bayar, Kembali dan Simpan Pembelian. Hitung pajak setelah potongan sesuai kebijakan toko.
- List Order Pembelian di bawah memakai tabel standar dengan Show/Hide, Struk dan Hapus. Kolom mencakup Total Belanja, Diskon, Bayar, Kembali, Tanggal, Kasir, Supplier, Sales dan Pembayaran. Pertahankan status Lunas dan Angsuran.
- **Usulan proses.** Bedakan PO yang baru diminta dan pembelian yang telah diterima. Hanya kuantitas diterima membentuk lot di MD04 atau rak MD01 sesuai tujuan. Penerimaan parsial menyisakan jumlah terbuka. Hubungkan sumber uang ke T04/T08/T09 dan sisa kewajiban ke T05. Dari MD04, aktifkan tombol Order Barang Sekarang ke T02. Cegah input manual lot dan penerimaan nota yang sama dua kali.

### T21 · Rekap PO

1. Kartu penuh Buat Rekap PO. Baris awal Tanggal otomatis dan Keterangan opsional. Kotak Saran jumlah PO dari sistem berisi tanggal awal/akhir penjualan, jarak antar pesanan, lama barang sampai, tambahan hari pengaman, supplier, centang sertakan produk kosong, maksimum produk dan Ambil Saran. Pertahankan teks bantuan dan pita informasi toska.
2. Rumus gambar menggunakan hari penjualan inklusif. Hari cakupan = jarak pesanan + waktu sampai + pengaman. Saran = pembulatan ke atas dari (terjual ÷ hari penjualan × hari cakupan) − stok sekarang, dibatasi minimum nol. Contoh 28 terjual dalam 14 hari, cakupan 9 + 1 + 0 hari, stok 6 menghasilkan saran 14. Simpan parameter, waktu dan hasil awal agar perubahan manual dapat diaudit.
3. Gunakan riwayat transfer untuk usulan jarak pesanan bila tersedia. Batas produk berlaku per kelompok sesuai petunjuk. Sediakan Tampilkan Produk per supplier dengan baris awal tidak dicentang, pencarian barang lokal, pencarian produk DC dan tempel Excel dua kolom barcode serta qty pcs, maksimal 2.000 baris. Produk DC baru dibuat lokal dengan stok nol setelah validasi dan konfirmasi. Tampilkan konflik barcode tanpa membuat duplikat.
4. Tabel pilihan memuat centang, Kode, Produk, Supplier, Stok Sekarang, HPP, Terjual, Sumber, Saran, Konversi, Dus, Pcs, Keterangan dan Qty PO yang dapat diubah. Hitung jumlah produk terpilih dan total qty sebelum Simpan. Contoh konversi 12 pcs per dus, 14 pcs = 1 dus dan 2 pcs.
5. Daftar Rekap PO memakai Display, pencarian kode/keterangan/status, Aksi, Kode, Tanggal, Keterangan, Dibuat Oleh, Item, Total Qty, Status, Dikirim ke DC. Draf menyediakan Detail, Ubah, Transfer ke DC dan Hapus. Terkirim hanya Detail dengan waktu serta pengirim. Saat gagal, simpan draf dan alasan. Jangan menaikkan stok ketika PO dikirim.

### Transfer, opname dan pengembalian

| Menu | UI dan alur | Kontrol penerimaan |
|---|---|---|
| T12 Transfer Stok | 6/6. Kartu kosong kiri terisi saat panah toska diklik. Kanan berisi tanggal, pencarian, ID TF, Tgl. TF, User DC, Ke Gudang sudah/belum | Usulan detail per barang memperlihatkan jumlah dikirim, diterima dan selisih. Terima sekali ke lot gudang. Bedakan dari transfer gudang ↔ rak MD01 |
| T13 Request Transfer | Menu saja. Usulan asal, tujuan, barang, qty, alasan, riwayat permintaan dan persetujuan | Draf → diajukan → disetujui/ditolak. Tautkan ID kiriman T12. Persetujuan belum mengubah saldo |
| T14 Stok Opname | 4/8. Tanggal Opname, Keterangan, Simpan Data. Daftar standar dengan ID, Tgl., User, Selesai dan Keterangan. Laporan biru dan Detail hijau. Ubah dan Hapus hanya bila belum selesai | Catat stok sistem per lot dan lokasi, jumlah fisik dan selisih. Jika stok berubah ketika dihitung, minta hitung ulang. Persetujuan membukukan satu koreksi dan mengunci sesi |
| T15 Retur Pembelian / Transfer | 12. Nomor Retur otomatis, Pilih Tipe Retur termasuk Retur ke DC, tautan format, area tempel, Simpan Data dan Pilih Barang dari Gudang. Daftar standar dengan Show/Hide. Bagian bawah gambar terpotong | Usulan detail lot, barang, tujuan, qty, alasan dan status. Tolak jumlah melebihi stok lot. Saat disahkan kurangi gudang, hubungkan koreksi utang atau klaim ke dokumen asal |
| T07 Retur Penjualan | 12. Cari Kode Slip/Invoice, detail transaksi kanan dan Masukkan Retur Penjualan. Daftar standar dengan Show/Hide. Pita hijau per nota memuat Struk, Invoice dan total. Baris memuat Hapus, Stock In bila tersedia, Tgl., Barang, Alasan, User, Jumlah dan Nominal | Maksimum = terjual − sudah diretur. Gunakan harga netto dan HPP asli. Kembalikan lewat metode asal atau kurangi piutang. Masuk lokasi retur MD07. Stock In setelah inspeksi memindahkan ke stok layak jual sekali, tanpa pengembalian dana kedua |

### T16 · Data Ongkos Kirim

Form 4/8 berisi No. Struk dengan ikon dokumen, Nominal Ongkir, Jenis Bayar, Tanggal Dikirim, Alamat Tujuan Lengkap, Atas Nama dan Nomor Handphone. Daftar memakai filter jenis pembayaran dan pencarian. Kolom terlihat mencakup Struk, Ubah, Hapus, Surat Jalan, No. Struk, Nominal Ongkir, Jenis Bayar, Kasir dan Atas Nama. Tujuan di sisi kanan terpotong. Usulan surat jalan mencantumkan dokumen, penerima, tujuan dan paket. Pastikan tagihan ongkir yang sudah ada pada nota tidak ditagih kembali. Batasi tampilan alamat serta telepon pada petugas terkait.

## 6. Kas, utang dan piutang

### Sumber dana

- **T04 Transaksi Lain, 4/8.** Kode otomatis, Tanggal dengan waktu, Keterangan multiline, Jenis Transaksi, Nominal dan Simpan Data. Daftar standar dengan Ubah/Hapus, Tgl., Keterangan, Pemasukan, Pengeluaran. Nominal positif masuk satu sisi. Tampilkan referensi untuk pembayaran otomatis. Koreksi dilakukan pada sumber.
- **T08 Kas Brankas dan T09 Rekening Bank.** Tiga kartu lebar di atas, Keluar kuning, Masuk hijau dan Total netral. Bawah 4/8 berisi Pilih Aksi, kode otomatis, Keterangan, Tanggal, Nominal dan Simpan Data. Kanan memakai Cari data, Struk, Tgl., Keterangan, Ref, Masuk, Keluar. T09 juga menampilkan User. Ubah dan Hapus dibatasi untuk entri manual yang masih dapat dikoreksi.
- Pindah kasir ke brankas menghasilkan dua sisi dengan ID sama. Angka contoh T08 masuk 22.999.915.988 dikurangi keluar 24.183.231.734 menghasilkan −1.183.315.746. Tampilkan tanda minus dan tautan rincian. Jangan menyimpulkan bahwa transaksi baru boleh menyebabkan saldo negatif. T09 dan L03 memakai sumber penerimaan transfer yang sama.

### Tagihan

Ketiga layar memakai tiga kartu ringkasan kuning, toska dan hijau untuk nominal, dibayar dan sisa, lalu form 4/8. Sisa per dokumen = pokok setelah koreksi − pembayaran sah. Tampilkan status terbuka, sebagian, lunas atau lewat jatuh tempo dengan teks. Pembayaran sebagian menyimpan waktu, metode, sumber dana, referensi, petugas serta bukti. Kunci tagihan saat pembayaran dan tolak kelebihan sampai kebijakan uang muka disetujui.

| Menu | Kiri | Kanan |
|---|---|---|
| T05 Tagihan Supplier | Kode Tagihan, Nomor Nota, Supplier, Tanggal Datang, Tanggal Jatuh Tempo, Total Nominal dan Simpan Data | Tanggal transaksi, Download PDF, cari. Faktur, Struk, Ubah, Hapus. Tampilkan supplier dan nota, tanggal datang dan tempo, Total, Sisa serta Total Hasil Search |
| T06 Tagihan Penjualan | Tanggal Tagihan, Total Nominal, Yang Menghutang, Simpan Tagihan. Pertahankan keterangan khusus migrasi piutang lama dan panel Struk Tagihan Penjualan | Tanggal, Semua Member, Download dan cari. Tagihan, Struk, Tgl., Nota, Nominal, Sudah Bayar, Belum Bayar dan Catatan dengan edit |
| T10 Tagihan Lain | Kode otomatis, Nomor Nota, Jenis Tagihan MD12, Tanggal Mulai, Tanggal Jatuh Tempo, Total Nominal dan Simpan Data | Tabel standar dengan Jenis, Tanggal, Total, Sisa dan baris total. Keadaan kosong menampilkan nilai nol |

**Pemeriksaan data acuan.** T05 menampilkan nominal Rp125.000, dibayar Rp210.000 dan sisa −Rp85.000, sementara tabel menyebut sisa Rp20.000. Cakupan ringkasan asli belum diketahui. Usulan gunakan filter yang sama untuk ringkasan dan semua hasil tabel, beri label jika berbeda, serta tandai selisih. T06 memiliki contoh konsisten Rp4.068.050 − Rp806.050 = Rp3.262.000. Piutang penjualan baru berasal dari T01. Form migrasi T06 membutuhkan izin terpisah dan tidak membuat omzet baru.

### T18–T20 · Pelanggan dan otorisasi

- **T18 Input PIN.** Hanya label yang terlihat. Pastikan dahulu apakah PIN untuk supervisor, voucher atau kartu. Jika untuk supervisor, tampilkan transaksi, aksi, nominal, alasan, identitas penyetuju dan masukan tersamar. Simpan hasil persetujuan tanpa PIN. Jangan memakai PIN member sebagai otorisasi petugas.
- **T19 Kinerja Pelanggan, 4/8.** Tanggal, Jumlah Pembeli Biasa, Jumlah Pembeli Voucher, Jumlah Total Pengunjung dan Simpan Data. Dua tombol sinkronisasi hijau pada jumlah pembeli. Daftar dengan Cari data, Ubah, Hapus, Tanggal, Pembeli Biasa, Pembeli Voucher, Total Pengunjung dan Kinerja. Contoh (50 + 5) ÷ 100 = 55%. Bila pengunjung nol tampilkan “—”. Tandai jumlah tidak wajar dan cegah hitung ganda.
- **T20 Promo DPC.** Hanya label yang terlihat. Usulan daftar kode, periode, cakupan, status dan detail manfaat. Tunda penerapan otomatis di kasir sampai definisi DPC, sumber data, prioritas terhadap MD14 dan kebijakan pembatalan jelas.

## 7. Data Laporan

### Lima layar dengan gambar

**L01 · Jurnal Transaksi.** Judul halaman Laporan Jurnal. Filter kiri 3/12 berisi Tanggal Mulai, Tanggal Selesai dan Filter hijau. Kartu kanan 9/12 memiliki kop toko, alamat, periode dan tiga bagian bertumpuk. Pertahankan label subtotal hijau terang serta indentasi rincian.

1. **Uang Kasir.** Dua kolom Keterangan dan Sub Total Uang Kasir. Urutan meliputi penjualan non-NFC, NFC Lain, NFC Santrilink, saldo awal, retur, tempo dan pelunasannya tunai/transfer, transfer menurut MD17, transaksi lain, donasi, total transaksi, kas kasir, uang kasir, pemindahan ke brankas, grand total, PPOB dan retail. Tampilkan penjelasan pada ikon informasi. Kelompok induk merupakan subtotal anak. Sumber eksternal yang belum tersambung diberi keterangan.
2. **Penjualan Harian.** No., Barang, Total Qty, Keluar (Jual), Sub Profit. Ringkas belanja, diskon, tempo/transfer, hasil dan profit. Tautkan baris ke transaksi pembentuknya.
3. **Transaksi.** Tanggal, Keterangan, Ref, Debit, Kredit, Pajak dan Profit. Kelompokkan tunai/transfer, tempo, lain-lain dan retur. Akhiri dengan total, kas akhir, total pajak dan profit. Kas akhir = saldo awal + seluruh kas masuk laci − kas keluar laci. Sertakan hanya arus tunai aktual, termasuk setoran dan pengembalian uang.

**L02 · Struk Penjualan.** Panel kiri 4/12 adalah pratinjau struk dengan nama toko, alamat, kontak, nomor, jenis pembayaran, kasir, tanggal, garis putus-putus, barang, harga × jumlah, potongan dan total per baris. Bawah memuat jumlah item, total normal, potongan, belanja, diskon, grand total, bayar, donasi, kembali, pesan kaki dan Cetak Struk. Usulan format termal 58/80 mm dan invoice A4. Panel kanan memakai ukuran halaman, Jenis pembayaran dan Cari data. Struk abu, Invoice hijau, Ubah kuning, Hapus merah, Edit Item toska bila diizinkan. Kolom terlihat Total Belanja, Diskon, Bayar, Donasi, Kembali, Tanggal dan Kasir. Klik Struk mengganti pratinjau di tempat. Dokumen final menggunakan koreksi tercatat dan cetak ulang bertanda salinan.

**L03 · Dana Transfer Masuk.** Kiri 3/12 berisi kartu Total Dana hijau, Dana Hari Ini toska, Dana Bulan Ini biru dan Dana Tahun Ini gelap. Kanan tabel standar Tanggal, Total, Keterangan dengan referensi pembayaran. Hitung penerimaan transfer terkonfirmasi saja. Kartu memakai periode kalender toko relatif hari ini. Pencarian menyaring daftar. Beri label cakupan. Contoh total 6.022.744 sama dengan dana masuk T09 pada gambar. Pisahkan transfer internal dan pengembalian.

**L04 · Jurnal Penjualan.** Filter 3/12 dengan Tanggal Mulai/Selesai, Supplier, Jenis, Sub Jenis yang mengikuti induk, Urutan Total Terjual dan Filter. Awal Paling Banyak Terjual. Kanan 9/12 memuat kop dan No., Barang, Supplier, Total Terjual, HPP per Produk, Omzet, Margin. Ringkasan Total Omzet dan Margin, Jumlah Diskon, Jumlah Retur, Grand Total Omzet dan Margin, Persentase Margin. Jika beberapa lot berbiaya berbeda, tampilkan rata-rata tertimbang dan gunakan biaya aktual lot untuk total. Persentase = margin bersih ÷ omzet bersih × 100, tampilkan “—” bila pembagi nol.

**L05 · Laporan Laba Rugi.** Filter tanggal 3/12 dan lembar laporan 9/12. Kop terpusat, baris kelompok tebal, rincian menjorok dan angka rata kanan pada kolom nilai, subtotal serta total. Ikuti urutan berikut.

| Kelompok pada gambar | Aturan rancangan |
|---|---|
| Pendapatan Penjualan | Tampilkan penjualan, potongan, retur, pajak, diskon, total dan donasi. Pisahkan pajak titipan dan donasi dari pendapatan toko |
| Penjualan Bersih, Harga Pokok Pembelian, Laba Kotor | Omzet bersih sebelum pajak dikurangi biaya barang yang benar-benar terjual setelah koreksi retur. Label biaya pada acuan perlu divalidasi |
| Beban Operasi | Beban penjualan termasuk gaji, beban biaya termasuk pengeluaran bulanan dan jumlah beban operasi |
| Pendapatan dan Biaya Lain | Tampilkan rincian pendapatan lain, biaya lain dan selisihnya |
| Laba Bersih | Laba kotor − beban operasi + pendapatan lain − biaya lain |

Jika sumber gaji, beban atau saldo awal belum tersedia, beri penanda **Data belum lengkap** dan sebutkan sumber yang kurang. Bedakan nilai nol terverifikasi dari sumber belum terhubung. Validasi pemetaan akun sebelum menggunakan laporan untuk penutupan buku.

### Delapan laporan yang baru terlihat di menu

Terapkan pola filter 3/12 dan hasil 9/12 sebagai rancangan awal. Semua membuka detail sumber dan menghormati izin toko serta tenant.

| ID | Filter yang diusulkan | Hasil minimum dan syarat |
|---|---|---|
| L06 | Periode, jenis dokumen, kasir, status | Tanggal, nomor, pihak, metode, bruto, potongan, pajak, netto dan tautan nota. Total selaras dengan L01 |
| L07 | Tanggal posisi, toko | Aset, kewajiban dan ekuitas. Perlu saldo pembuka dan pemetaan akun lengkap. Tampilkan selisih bila tidak seimbang |
| L08 | Kasir, sesi, periode | Saldo awal, tunai masuk/keluar, setoran, saldo seharusnya, fisik dan selisih, dengan rincian nonkas terpisah |
| L09 | Periode, barang, lokasi, jenis | Stok awal, masuk, keluar, koreksi, akhir dan tanggal penjualan terakhir. Cocokkan definisi Moving dengan pemilik toko |
| L10 | Periode, lantai MD15, jenis | Qty, omzet, retur dan margin per lantai. Simpan lokasi saat jual. Kategori lintas lantai tidak boleh menggandakan baris |
| L11 | Periode, tenant, kasir | Penjualan, diskon, retur dan bersih per tenant. Pengguna tenant hanya melihat cakupannya |
| L12 | Periode, ID kartu tersamar, member, operasi | Saldo pembuka, isi ulang, bayar, pengembalian, saldo akhir dan referensi. Gunakan seluruh riwayat, melampaui batas 50 entri pada layar kartu |
| L13 | Periode, tenant, versi perjanjian | Dasar pembagian, persentase, bagian toko, bagian mitra dan selisih pembulatan. Jangan menghasilkan nominal final sebelum perjanjian dikonfirmasi |

## 8. Kontrak implementasi dan integrasi

- Gunakan Laravel 13, PHP 8.4, MySQL 8 sebagai target, Blade, Tailwind 4, DaisyUI, Alpine, Fortify, Spatie dan Pest. Uji kompatibilitas MySQL 8 dan transaksi konkurensi secara khusus. Gunakan komponen tampilan bersama tanpa menggandakan logika saldo atau harga di JavaScript.
- Tambahkan rute GET per layar dan POST per tindakan bisnis. Contoh `/transaksi/kasir`, `/transaksi/penjualan/{id}/selesaikan`, `/laporan/jurnal-penjualan`. Pertahankan autentikasi dan pemeriksaan akun aktif di [routes/web.php](routes/web.php). Jangan mengandalkan menu yang disembunyikan untuk otorisasi.
- [MasterData.php](app/MasterData.php) menyediakan katalog dan referensi. Tambahkan izin modul baru melalui migrasi untuk instalasi yang sudah berjalan. Bedakan lihat, buat, konfirmasi, cetak, ekspor, lihat HPP, koreksi, pembatalan dan persetujuan. Catat penolakan relevan tanpa data rahasia.
- [Inventory.php](app/Inventory.php) dan tabel balances sudah memisahkan warehouse, shelf dan returned. Gunakan satu layanan mutasi untuk penjualan, penerimaan, retur dan opname. Catat pergerakan per lot serta lokasi asal/tujuan. Usulan pengambilan lot tertua lebih dahulu, kunci lot berurutan dan hitung ulang ketersediaan sebelum menyimpan.
- [WalletController.php](app/Http/Controllers/WalletController.php) sudah menangani lookup, deposit dan payment. Pisahkan logika saldo ke layanan yang dapat dipanggil checkout dalam transaksi database yang sama. Tambah operasi pengembalian dengan ID retur unik dan referensi pembayaran asal. Tangani pembayaran kartu manual terdahulu melalui pencocokan eksplisit. Jangan menganggap semua mutasi lama memiliki nota POS.
- Simpan ID toko, tenant, kasir, waktu, status, versi dan referensi sumber. Pisahkan sesi kas, keranjang/hold, nota dan item, alokasi lot, pembayaran, PO dan penerimaan, pergerakan kas, tagihan dan angsuran, retur dan opname. Simpan nama, satuan, harga, HPP, tarif, diskon serta identitas lokasi saat transaksi terjadi. Mengubah master kemudian tidak mengubah hasil laporan lama.
- Gunakan bilangan rupiah utuh untuk pembayaran, desimal tetap untuk jumlah dan biaya. Alokasikan diskon nota secara proporsional ke item dan berikan sisa pembulatan ke satu baris secara deterministik. Saat retur parsial jangan melebihi nominal, pajak, HPP atau poin yang masih dapat dibalik.
- Setiap komit memakai token unik dan batas unik dokumen sumber. Respons ulang untuk muatan identik mengembalikan nota yang sama. Konflik muatan ditolak. Transaksi lokal harus berhasil seluruhnya atau dibatalkan seluruhnya. Kiriman DC dan layanan eksternal memakai antrean dengan ID referensi dan status konfirmasi.
- Hapus pada draf memerlukan konfirmasi. Pada dokumen final gunakan pembatalan atau transaksi pembalik dengan alasan dan persetujuan. Riwayat memuat ID asal, dokumen pengganti, pelaku dan waktu. Jangan menghapus transaksi final secara fisik.
- Filter periode mulai inklusif hingga awal hari setelah tanggal akhir secara eksklusif. Gunakan waktu kejadian untuk mutasi kas dan waktu pengesahan untuk penjualan. Indeks berdasarkan toko, waktu, status dan referensi. Target awal p95 pencarian barang ≤500 ms dan laporan bulanan ≤2 detik pada 10.000 nota uji. Ukur sebelum rilis.

### Hak akses awal yang diusulkan

| Peran | Kegiatan | Pembatasan |
|---|---|---|
| Full Administrator | Semua menu dan konfigurasi | Koreksi tetap beralasan dan tercatat |
| Kasir Tenant | T01, sesi sendiri, hold sendiri, cetak ulang nota sendiri, pembayaran kartu lewat checkout | Tanpa HPP, akses lintas tenant, isi ulang bebas atau hapus nota final |
| Petugas Stok | Penerimaan, permintaan, transfer, opname, persiapan PO dan retur | Tidak dapat menyetujui koreksi sendiri atau membayar tagihan tanpa izin |
| Supervisor, usulan | Retur, penghapusan cart, otorisasi diskon, tutup sesi dan selisih | Terbatas toko yang ditugaskan |
| Keuangan, usulan | Tagihan, brankas, bank dan laporan yang ditugaskan | Ekspor dan pembatalan memerlukan izin khusus |

## 9. Tahap pengerjaan dan kriteria selesai

| Tahap | Pekerjaan | Bukti untuk melanjutkan |
|---|---|---|
| A · Fondasi | Navigasi tiga grup, izin, tata letak, komponen cetak, sesi, skema nota dan mutasi, data uji | Perpindahan antargrup tanpa kedipan. Pengguna terlarang ditolak pada URL langsung |
| B · Kasir tunai | T03, T01 tunai, T11, T17, L02, L01 dasar | Satu penjualan bisa ditahan, dilanjutkan, dibayar dan dicetak. Stok dan uang laci cocok |
| C · Pembayaran | RFID MD16, transfer MD17, tempo T06, T04, T08, T09, L03 dan perluasan L01 | Uang tunai, kartu, piutang dan rekening dapat direkonsiliasi. Uji pembayaran ganda lulus |
| D · Pembelian | T02, T05, T10 dan penghubung MD04 | PO, penerimaan lot parsial, angsuran, sisa dan cetak pembelian konsisten |
| E · Retur dan stok | T07, T12–T16 dengan simulasi DC untuk pengujian | Retur parsial, inspeksi, pengiriman, transfer dan koreksi stok teruji tanpa mutasi ganda |
| F · Analisis | T19, T21, L01 lengkap, L04, L05 | Saran PO dapat dijelaskan. Omzet, biaya dan margin sama hingga tingkat nota |
| G · Pelengkap | T18, T20, L06–L13, penyedia eksternal dan validasi tampilan T13 | Acuan tambahan dan aturan tersedia. Setiap hasil dapat ditelusuri dan dibatasi per izin |

### Skenario penerimaan lintas layar

- [ ] **NAV** Buka Master Data → Transaksi → Data Laporan → Back → Forward. Elemen sidebar dan posisi gulir tetap. Saat dua menu diklik cepat, hasil terakhir tampil. Batal pindah dari cart berisi tidak menghilangkan barang.
- [ ] **VIS** Bandingkan 23 tampilan dengan gambar pada skala konten yang sama. Verifikasi urutan panel, warna aksi, label dan tabel. Uji keyboard, layar 1440, 1024, 768 dan 390 px, cetak dan mode pengurangan gerak. Simpan bukti tanpa data pelanggan.
- [ ] **KAS** Saldo awal Rp200.000, transaksi contoh T01, donasi Rp172 dan setoran brankas Rp50.000 menghasilkan kas laci Rp249.000. Pendapatan barang Rp98.828 sebelum biaya. Cetak ulang tidak mengubah angka.
- [ ] **HOLD** Simpan keranjang terakhir lalu coba lanjutkan dari dua sesi. Hanya satu boleh berhasil. Stok dan kas tidak berubah sebelum pembayaran.
- [ ] **RFID** Saldo Rp50.000, bayar Rp12.500 → Rp37.500. Kirim ulang token yang sama, tetap satu nota dan satu debit. Retur Rp2.500 → Rp40.000. PIN salah, kartu nonaktif, stok habis atau saldo kurang tidak boleh meninggalkan mutasi.
- [ ] **NONKAS** Transfer Rp80.000 muncul sekali pada T09 dan L03. Nota tempo Rp120.000 dibayar tunai awal Rp20.000 lalu dicicil transfer Rp40.000. Sisa Rp60.000, omzet nota tetap Rp120.000.
- [ ] **PO** Pesan 20 unit, terima 12 lalu 8. Ulangi konfirmasi penerimaan kedua. Stok bertambah tepat 20. Nota supplier Rp125.000 dibayar Rp105.000 menyisakan Rp20.000.
- [ ] **STOK** Dua kasir membeli unit terakhir pada saat yang sama. Hanya satu berhasil. Retur satu unit ke lokasi retur, lalu Stock In sekali. Opname yang memakai saldo lama ditolak sampai diverifikasi ulang.
- [ ] **MARGIN** Jual 3 unit @Rp20.000 dengan HPP @Rp12.000 dan diskon nota Rp6.000. Retur 1 unit senilai Rp18.000. Tanpa pajak atau biaya lain, omzet bersih Rp36.000, HPP Rp24.000, margin Rp12.000 atau 33,33%. L04 dan L05 harus sesuai sesudah harga master diubah.
- [ ] **REKAP** Verifikasi saran 14 pcs pada T21, batas tempel 2.000 baris, barcode dengan nol awal, pilihan manual dan pengiriman ulang ketika respons DC terlambat.
- [ ] **AKSES** Uji tenant lain, sesi kas tertutup, ekspor terbatas, pengguna dinonaktifkan dan pembayaran setelah sesi habis. PIN tidak tersimpan di log, URL, cetakan atau draf.

## 10. Keputusan yang masih terbuka

| Saat dibutuhkan | Yang perlu dipastikan | Perilaku sementara |
|---|---|---|
| Sebelum checkout final | Potongan member, prioritas promo, pajak termasuk atau tambahan, donasi, pembulatan, printer | Uji aturan T01 dengan harga sintetis. Tampilkan rincian hitung pada konfirmasi |
| Sebelum pembayaran eksternal | Penyedia PPOB, voucher, NFC eksternal dan bukti status transfer | Jalankan RFID lokal. Hindari menyatakan pembayaran penyedia berhasil tanpa konfirmasi |
| Sebelum penerimaan dan retur | Isi tab Surat PO, skema DC, profil biaya lot, otoritas refund | Gunakan simulasi terisolasi dan pertahankan dokumen sumber |
| Sebelum pelaporan resmi | Cakupan kartu ringkasan, perlakuan pajak dan donasi, saldo pembuka serta biaya | Tampilkan status kelengkapan dan selisih rekonsiliasi |
| Sebelum menyamakan seluruh layar | Gambar T13, T18, T20, L06–L13, modal kasir, struk cetak, bagian tabel terpotong | Tandai sebagai rancangan awal. Jangan mengklaim kesesuaian visual pada layar yang belum diperiksa |
