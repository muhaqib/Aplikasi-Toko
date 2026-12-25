# Aplikasi Toko

Aplikasi POS berbasis web untuk penjualan, persediaan per lot, saldo member, penggajian, biaya dan laporan toko. Ada **70 halaman dalam 9 kelompok menu**. Menu yang muncul mengikuti hak akses pengguna. Waktu aplikasi mengikuti Asia/Jakarta.

- [Mulai berjualan](#mulai-berjualan)
- [Persediaan, pembelian dan retur](#persediaan-pembelian-dan-retur)
- [Member dan kartu](#member-dan-kartu)
- [Peta menu dan laporan](#peta-menu-dan-laporan)
- [Karyawan, biaya dan aktiva](#karyawan-biaya-dan-aktiva)
- [Cetak, backup dan akun](#cetak-backup-dan-akun)
- [Instalasi lokal](#instalasi-lokal)
- [Hasil pengujian](#hasil-pengujian)
- [Jika terjadi masalah](#jika-terjadi-masalah)

## Mulai berjualan

Jika server lokal sudah aktif, buka [halaman login](http://127.0.0.1:8000/login). Gunakan akun toko Anda. Untuk instalasi kosong, ikuti [langkah instalasi](#instalasi-lokal) terlebih dahulu.

### Persiapan administrator

1. Buka **Master Data → Data Jenis Barang**. Tambahkan kategori, lalu lengkapi supplier, subjenis dan lantai jika digunakan.
2. Buka **Data Barang**. Masukkan kode unik, nama, harga beli dan jual, tenant, status aktif serta jenis pelacakan stok. Untuk barang fisik, pastikan stok tersedia di rak. Stok gudang perlu dipindahkan ke rak sebelum dijual.
3. Siapkan **Jenis Transfer** jika toko menerima transfer. Tambahkan **Tipe Member** sebelum mendaftarkan pelanggan.
4. Di **Pengaturan → Pengaturan Struk**, isi identitas toko, nomor telepon, alamat, keterangan, catatan kaki dan ukuran kertas. Simpan setelah memeriksa pratinjau.
5. Buat akun per petugas melalui **Data Kasir**. Periksa peran, tenant dan hak akses sebelum menyerahkan akun.

### Buka kas, layani pelanggan dan tutup kas

| Tahap | Tindakan | Hasil yang diperiksa |
| --- | --- | --- |
| Buka | Pilih **Transaksi → Saldo Awal** dan masukkan uang tunai awal | Satu sesi kas aktif untuk kasir tersebut |
| Belanja | Buka [App Kasir](http://127.0.0.1:8000/transaksi/kasir), pindai kode atau cari barang, ubah jumlah dan pilih member bila perlu | Harga, stok, potongan, pajak dan total sesuai |
| Tunda | Pilih **Simpan Dulu**, lalu lanjutkan dari **Transaksi Hold → Cart** dengan akun kasir yang sama | Pesanan tertunda belum menjadi penjualan |
| Bayar | Pilih metode, isi data pembayaran dan konfirmasi | Nota tersedia di **Struk Penjualan** dan stok barang terlacak berkurang |
| Periksa | Cocokkan **Jurnal Transaksi**, **Jurnal Penjualan** dan **Laporan Kasir** | Kas tunai, transfer dan penjualan tempo dapat dibedakan |
| Tutup | Selesaikan atau kosongkan keranjang aktif. Kembali ke **Saldo Awal**, masukkan kas fisik dan beri alasan bila ada selisih | Sesi ditutup dan selisih tercatat |

**Contoh pemeriksaan tunai** — Saldo awal Rp100.000. Dua barang seharga Rp10.000 per unit dibayar Rp50.000. Tanpa diskon, pajak, donasi atau mutasi lain, kembalian Rp30.000 dan saldo laci Rp120.000. Bila satu barang diretur tunai, penjualan bersih menjadi Rp10.000 dan saldo laci Rp110.000.

| Metode | Yang harus diisi | Dampak |
| --- | --- | --- |
| Cash | Uang diterima, donasi opsional dari kembalian | Laci bertambah sebesar nilai transaksi dan donasi |
| Transfer | Jenis transfer dan referensi unik | Penerimaan masuk ke bank |
| Tempo | Member, tanggal jatuh tempo dan uang muka di bawah total | Uang muka masuk ke kas dan sisanya menjadi piutang |
| RFID | ID kartu aktif, member yang sesuai dan PIN enam digit | Saldo member berkurang setelah validasi |

Keranjang aktif menyinkronkan barang dan jumlah. Gunakan **Simpan Dulu** untuk menyimpan pesanan tertunda. Saat koneksi terputus setelah pembayaran, cari nomor nota dan periksa histori sebelum mengulang.

## Persediaan, pembelian dan retur

- **Pengadaan** — Di **Rekap PO**, pilih periode penjualan, supplier dan hari cakupan untuk memperoleh saran jumlah. Periksa baris yang dipilih, simpan draf lalu minta persetujuan. Di **Order/Pembelian**, pilih PO atau buat pembelian langsung. Isi nomor nota supplier, tujuan gudang atau rak, biaya, jumlah dan pembayaran. Penerimaan sebagian menyisakan jumlah yang belum diterima.
- **Transfer** — Buat **Request Transfer**, setujui lalu terima di **Transfer Stok** menggunakan ID transfer unik. Penerimaan masuk ke gudang. Alur ini dicatat lokal dan belum terhubung otomatis ke pusat distribusi.
- **Gudang dan rak** — Gunakan mutasi di **Data Barang** untuk memilih barang, lot, arah perpindahan dan jumlah. Periksa saldo di **Data Gudang** dan **Data Aset Barang**. Jangan mencatat pembelian baru untuk perpindahan internal.
- **Stok Opname** — Pilih lokasi, barang dan lot, masukkan jumlah fisik lalu tambahkan. Barang yang sama dapat dihitung dalam beberapa lot di satu dokumen. Periksa kolom lot dan stok sistem. Simpan lalu minta pengguna lain yang berwenang menyetujui. Jika saldo berubah sejak dihitung, hitung ulang.
- **Retur Penjualan** — Pilih nota, baris, jumlah dan alasan. Retur mengurangi piutang yang masih terbuka terlebih dahulu. Selisih dikembalikan melalui metode terkait. Barang terlacak masuk inspeksi. Gunakan **Stock In** setelah barang layak kembali ke rak.
- **Retur Pembelian / Transfer** — Pilih dokumen asal dan baris barang. Pastikan saldo lot di lokasi asal mencukupi. Retur pembelian mengurangi utang yang tersisa sebelum memperhitungkan pengembalian uang.

## Member dan kartu

1. Buat **Tipe Member** dan **Data Member**. Kode member digunakan untuk mencari pelanggan dan mencetak kartu.
2. Di **Kartu RFID / NFC**, hubungkan ID kartu ke member dan atur PIN enam digit. Pertahankan angka nol di awal ID.
3. Pindai atau ketik ID lalu tekan Enter. Periksa pemilik dan saldo. Untuk mengisi saldo, pilih **Isi Saldo**, masukkan nominal dan konfirmasi setelah uang diterima.
4. Untuk penjualan barang, gunakan pembayaran RFID di **App Kasir**. Fitur **Bayar** di halaman kartu mencatat pembayaran dengan referensi struk. Jangan mendebit dua kali untuk nota yang sama.
5. Cocokkan mutasi, saldo awal dan akhir di **Laporan NFC**. Retur penjualan RFID yang telah dibayar mengembalikan nilai terkait ke saldo kartu.

**Saldo tersimpan di database aplikasi.** Kartu fisik menyediakan ID untuk mencari akun. Barcode pada kartu member cetak menggunakan kode member dan tidak menggantikan ID RFID atau PIN.

## Peta menu dan laporan

### Master Data · 17 halaman

| Menu | Fungsi |
| --- | --- |
| Data Jenis Barang, Sub Jenis Barang, Lantai | Klasifikasi produk dan pemetaan kelompok ke lantai |
| Data Barang, Data Supplier, Data Gudang | Katalog, foto, pemasok, lot, penerimaan dan mutasi |
| Data Aset Barang, Peringatan Stok | Nilai persediaan dan barang aktif terlacak dengan stok rak paling banyak dua unit |
| Tipe Member, Data Member, Kartu RFID / NFC | Diskon, identitas pelanggan, kartu dan saldo |
| Data Kasir, Hak Akses, Data Catatan | Akun pengguna, izin per menu dan catatan |
| Data Jenis Tagihan, Jenis Transfer, Promo & Bonus | Referensi tagihan, kanal pembayaran dan syarat bonus |

Untuk impor, buka **Data Barang**, unduh template Excel lalu isi sheet **Data**. Sheet **Panduan** menjelaskan kolom dan sheet **Referensi** menyediakan ID jenis, subjenis dan supplier. Unggah berkas XLSX, XLS atau CSV, periksa pratinjau lalu konfirmasi. Maksimal 2.000 baris dan ukuran berkas 10 MB. Kode barang yang sudah ada memperbarui detail produk tanpa mengganti stok yang sudah tercatat. Stok pada barang baru menjadi stok awal rak. Hindari kode berulang.

### Transaksi · 21 halaman

| Menu | Kegunaan |
| --- | --- |
| Saldo Awal, App Kasir, Transaksi Hold, Hapus Cart | Sesi kas, penjualan, pesanan tertunda dan penghapusan baris keranjang aktif dengan alasan |
| Rekap PO, Order/Pembelian, Request Transfer, Transfer Stok | Perencanaan dan penerimaan barang |
| Stok Opname, Retur Penjualan, Retur Pembelian / Transfer | Pemeriksaan fisik dan koreksi berbasis dokumen |
| Tagihan Supplier, Tagihan Penjualan, Tagihan Lain | Utang, piutang dan angsuran. Jangan masukkan kembali tagihan yang telah terbentuk dari transaksi tempo |
| Transaksi Lain, Kas Brankas, Rekening Bank | Pemasukan, pengeluaran dan setoran dari laci ke brankas |
| Ongkos Kirim | Hubungkan nota penjualan dengan penerima, ongkir dan surat jalan |
| Input PIN | Daftar dokumen yang menunggu persetujuan. Persetujuan dilakukan di menu asal oleh pengguna berwenang |
| Kinerja Pelanggan, Promo DPC | Rekap pengunjung dan pembeli per hari serta pencatatan draf promo. Kelola bonus kasir di **Promo & Bonus** |

### Data Laporan · 13 halaman

| Menu | Cara membaca |
| --- | --- |
| Jurnal Transaksi | Ringkasan penerimaan, penjualan, pelunasan, retur dan mutasi kas |
| Struk Penjualan | Cari nota, lihat rincian dan cetak ulang menggunakan pengaturan struk saat ini |
| Dana Transfer | Rincian penerimaan transfer dalam periode dan ringkasan harian, bulanan, tahunan |
| Jurnal Penjualan | Jumlah terjual, omzet, harga pokok penjualan (HPP) dan margin per barang setelah retur |
| Laporan Laba Rugi | Laba kotor serta pengaruh gaji, biaya, penyusutan dan transaksi lain |
| Rincian Laporan | Referensi dokumen, operator, metode, nominal, uang masuk, uang keluar dan status |
| Neraca | Ringkasan mutasi dan saldo kewajiban sampai tanggal akhir. Belum mencakup neraca akuntansi lengkap dengan saldo pembuka dan ekuitas |
| Laporan Kasir | Saldo awal, kas sistem, uang fisik dan selisih per sesi |
| Laporan Moving | Pergerakan berdasarkan dokumen penjualan, pembelian, transfer dan retur. Perpindahan internal dan saldo pembuka tidak termasuk |
| Penjualan Perlantai, Laporan Tenant | Agregasi penjualan menurut pemetaan lantai atau tenant |
| Laporan NFC | Riwayat saldo kartu dengan ID tersamarkan |
| Laporan Bagi Hasil | Simulasi persentase atas omzet bersih. Periksa kembali persentase sebelum digunakan untuk pembayaran |

### Grafik Penjualan · 3 halaman

Pilih **Per-Barang**, **Per-Bulan** atau **Per-Tahun**. Gunakan filter tanggal dan pilih jumlah terjual atau omzet bersih. Arahkan penunjuk ke batang atau buka rincian angka. Samakan periode dan cakupan pengguna sebelum membandingkan dengan Jurnal Penjualan. Retur mengurangi angka pada tanggal retur dan pajak dipisahkan dari omzet.

## Karyawan, biaya dan aktiva

### Karyawan · 6 halaman

1. Buat **Jabatan Karyawan** dengan tunjangan bulanan dan **Akun Gaji** untuk penghasilan atau potongan tambahan.
2. Isi **Data Karyawan**, gaji pokok, tarif makan dan transport per hari serta jadwal kerja. Akun login kasir dikelola terpisah.
3. Di **Data Absensi**, pilih karyawan dan bulan. Catat jam datang dan pulang pada hari yang sama. Hanya satu catatan per orang per hari.
4. Catat **Kasbon** dan sumber dana. Pembayaran bisa dicicil langsung atau dipotong saat penggajian. Potongan gaji dialokasikan ke kasbon tertua terlebih dahulu.
5. Buka **Gaji Karyawan**, pilih karyawan dan bulan. Periksa jumlah hadir, komponen gaji, potongan dan sumber dana sebelum menyimpan serta mencetak slip.

Gaji diterima = gaji pokok + tunjangan jabatan + hari hadir × (makan + transport) + penghasilan tambahan − potongan akun − cicilan kasbon.

Slip yang tersimpan mengunci absensi pada periode tersebut. Untuk koreksi absensi, batalkan slip melalui tindakan hapus yang berwenang, perbaiki absensi lalu buat ulang slip. Periksa kembali kas dan sisa pinjaman. Kasbon dicatat sebagai piutang sehingga cicilan tidak menjadi beban gaji kedua.

### Biaya · 2 halaman

Buat **Jenis Biaya** lalu masukkan **Data Biaya** dengan keterangan dan nominal. Pilih tunai dari kasir atau brankas, atau transfer dari bank. Kas kasir memerlukan sesi terbuka. Koreksi membuat pembalikan mutasi. Hindari mencatat pengeluaran yang sama lagi di Transaksi Lain.

### Aktiva Tetap · 2 halaman

Daftarkan harga di **Jenis Aktiva Tetap**. Masukkan penyusutan secara manual lewat **Nilai Aktiva Tetap**. Total penyusutan per jenis dibatasi sebesar harga yang tercatat. Beban penyusutan masuk laba rugi tanpa arus kas. Data Aset Barang di Master Data khusus persediaan.

## Cetak, backup dan akun

### Pengaturan · 5 halaman

| Menu | Langkah |
| --- | --- |
| Pengaturan Struk | Isi header dan footer, unggah logo PNG/JPG maksimal 256 KB, pilih ukuran 58 mm, 80 mm atau A4, lalu simpan. Logo tampil di sebelah kiri nama toko pada struk |
| Print Barcode | Cari produk dan masukkan jumlah label Code 128 |
| Print Member Card | Pilih member dan jumlah kartu dengan barcode kode member |
| Cetak Pricetag | Periksa nama, harga jual serta kode sebelum mencetak |
| Backup Database | Full Administrator memasukkan password saat ini lalu mengunduh SQL MySQL |

Gunakan skala 100% dan uji satu lembar sebelum mencetak banyak. Batas cetak label adalah 100 per kode dan 300 per pekerjaan. Pada tabel yang menyediakan ekspor, pilih CSV, Excel atau cetak sesuai izin. Gunakan opsi simpan PDF di dialog cetak jika tersedia.

Backup memerlukan program `mysqldump` yang dapat dijalankan oleh proses PHP. Simpan SQL di tempat terbatas. Salin foto produk dan konfigurasi secara terpisah. Untuk menguji pemulihan, gunakan database kosong yang terisolasi, lalu cocokkan jumlah nota, saldo kartu dan stok sebelum mempertimbangkan pemulihan operasional.

### Histori · 1 halaman dan menu System

Di **Histori**, cari bulan dengan format `YYYY-MM`, pilih **Detail** lalu cari aktivitas, pengguna atau nomor dokumen. Login dan logout tercatat sejak fitur pencatatan tersebut dipasang.

Di bagian bawah sidebar, **Ganti Password** meminta password saat ini dan konfirmasi password baru minimal delapan karakter. **Logout** membuka dialog. Pilih **Tidak** untuk kembali atau **Ya, Keluar!** untuk mengakhiri sesi akun. Tutup kas secara terpisah sebelum keluar.

| Peran bawaan | Akses utama |
| --- | --- |
| Full Administrator | Seluruh menu dan backup database |
| Kasir Tenant | Penjualan, saldo awal, hold, struk dan referensi yang diizinkan |
| Petugas Stok | Persediaan, mutasi, pembuatan PO, permintaan transfer dan opname |

Hak akses aktual mengikuti konfigurasi toko. Gunakan akun berbeda untuk pembuat dan penyetuju stok opname.

## Instalasi lokal

Lingkungan acuan menggunakan PHP 8.4, Laravel 13, Composer, MySQL 8, Node.js 22 dan npm. Antarmuka menggunakan Blade, Tailwind CSS 4, DaisyUI, Alpine.js dan Vite. Autentikasi menggunakan Laravel Fortify dan izin menggunakan Spatie Permission.

**Instalasi baru** — Siapkan database kosong. Jalankan dari direktori proyek. Salin konfigurasi hanya jika belum ada.

```sh
composer install
npm ci
test -f .env || cp .env.example .env
```

Isi `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` dan `DB_PASSWORD` di `.env`. Gunakan `APP_ENV=local` untuk pengembangan. Jalankan perintah pembuatan kunci hanya bila `APP_KEY` masih kosong.

```sh
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Jika tabel pengguna kosong, seeder membuat akun `admin`. Password acak ditampilkan di terminal pada lingkungan lokal. Simpan dengan aman lalu ganti setelah login. Seeder tidak mereset password akun yang sudah ada.

**Proyek yang sudah berjalan** — Pertahankan `.env` dan kunci aplikasi. Sesudah pembaruan kode, pastikan dependensi sesuai berkas pengunci, buat backup, periksa migrasi, terapkan migrasi tertunda dan bangun ulang aset.

```sh
php artisan migrate:status
php artisan migrate
npm run build
```

Jalankan `php artisan serve` jika server lokal belum aktif. Gunakan `npm run dev` saat mengembangkan tampilan. Untuk Ubuntu dan Nginx, arahkan root web ke `public/`, gunakan PHP-FPM, matikan debug di produksi dan pastikan proses PHP dapat menulis ke `storage/` dan `bootstrap/cache/`.

## Hasil pengujian

Diperiksa pada **18 Desember 2026**. Pengujian transaksi memakai database SQLite sementara dalam memori. Pemeriksaan MySQL lokal mencakup status migrasi. Tidak ada transaksi uji yang dimasukkan ke database toko.

| Pemeriksaan | Hasil |
| --- | --- |
| Pest | **31 tes lulus, 429 pemeriksaan** |
| Halaman dan navigasi | 70 menu berhasil dirender dan dilalui dalam simulasi DOM. Sidebar tetap, tombol kembali dan maju serta peringatan formulir diuji |
| Kasir dan persediaan | Simulasi input kode sampai struk, penjualan, hold, retur, pembayaran RFID, penerimaan PO sebagian, transfer dan opname lulus pada skenario yang diuji |
| Administrasi | Pengujian akses, login ulang, password, histori, struk, gaji, cicilan, biaya, penyusutan dan koreksi lulus |
| Aset antarmuka | Build Vite berhasil. Peringatan ukuran paket ekspor Excel masih muncul |
| Backup | Penolakan akses dan password salah diuji. Pemeriksaan sebelumnya atas skema menggunakan mysqldump berhasil |

**Perbaikan yang diuji ulang** — Stok opname sebelumnya menimpa baris saat produk yang sama ditambahkan dari lot lain. Formulir kini memisahkan lot dan menampilkan stok sistem masing-masing. Server menerima dua lot berbeda untuk satu barang, menolak lot ganda dan memeriksa saldo lagi saat persetujuan.

Untuk mengulang pengujian otomatis, pastikan `phpunit.xml` memakai `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:` serta ekstensi PHP SQLite tersedia. Jalankan di lingkungan pengembangan tanpa konfigurasi produksi yang tersimpan dalam cache.

```sh
npm run build
vendor/bin/pest --compact
```

Skenario tersimpan di [MasterTest](tests/Feature/MasterTest.php), [TradeTest](tests/Feature/TradeTest.php), [OperationsTest](tests/Feature/OperationsTest.php) dan [SettingsTest](tests/Feature/SettingsTest.php). Simulasi DOM dilakukan terpisah dari Pest. Lolos render halaman belum membuktikan semua kombinasi input, izin dan perangkat.

### Pemeriksaan sebelum dipakai di toko

- [ ] Gunakan printer sebenarnya untuk menguji ukuran struk, label harga dan kartu. Pindai ulang barcode hasil cetak.
- [ ] Uji reader RFID fisik dengan ID berawalan nol, lalu cocokkan saldo setelah pengisian, pembayaran dan retur.
- [ ] Unduh backup penuh dan uji pemulihan pada database terpisah.
- [ ] Uji dua kasir bersamaan di MySQL, termasuk perebutan stok terakhir dan koneksi putus saat pembayaran.
- [ ] Periksa hasil ekspor Excel, CSV, PDF dan tampilan ponsel di browser operasional.

## Jika terjadi masalah

| Gejala | Pemeriksaan pertama |
| --- | --- |
| Login gagal | Pastikan database dan username benar, akun aktif dan password berasal dari instalasi ini |
| Menu hilang atau akses ditolak | Periksa peran dan izin, lalu login ulang setelah perubahan akses |
| Barang ada tetapi tidak bisa dijual | Periksa status aktif, tenant, saldo rak dan lot. Pindahkan dari gudang bila perlu |
| Tidak bisa membuka atau menutup kas | Periksa sesi aktif, keranjang yang belum selesai dan alasan selisih |
| Omzet berbeda dengan kas | Samakan periode dan pengguna. Pisahkan transfer, tempo, pembayaran kartu, donasi, pajak, angsuran dan retur |
| Tampilan belum berubah | Jalankan `npm run build`, pastikan server Vite sesuai mode yang dipakai dan muat ulang halaman |
| Backup gagal | Pastikan akun Full Administrator, password benar, koneksi MySQL dan akses proses PHP ke mysqldump |

Dokumen pendamping tersedia di [PRD Master Data](prd.md) dan [PRD Transaksi dan Laporan](prd-transaksi-laporan.md).
