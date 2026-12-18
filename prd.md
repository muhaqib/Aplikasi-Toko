# PRD aplikasi POS · Master Data

Lanjutkan ke [PRD Transaksi dan Data Laporan](prd-transaksi-laporan.md) untuk alur kasir, pembayaran RFID, pembelian, persediaan, keuangan dan laporan beserta acuan UI.

Rancangan v1 · 18 Desember 2026 · Bahasa Indonesia · Desktop sebagai acuan utama

## Stack pilihan

| Komponen | Teknologi |
|---|---|
| Framework | Laravel 13 |
| Backend | PHP 8.4 |
| Frontend | Blade |
| CSS | Tailwind CSS 4 |
| JavaScript | Alpine.js |
| Database | MySQL 8 |
| UI | DaisyUI / Flowbite |
| Autentikasi | Laravel Fortify |
| Hak akses | Spatie Laravel Permission |
| Konteks AI | Laravel Boost |
| Pengujian | Pest |
| Deployment | Ubuntu + Nginx |

Tahap A dimulai dengan instalasi Laravel 13 pada PHP 8.4. Setelah itu, siapkan koneksi MySQL 8, autentikasi Fortify, hak akses Spatie dan pengujian Pest. Gunakan Blade, Tailwind CSS 4 dan Alpine.js untuk komponen bersama. Pilihan antara DaisyUI dan Flowbite masih terbuka. Bandingkan hasil form dan tabel MD02 dengan screenshot sebelum menerapkan komponen ke seluruh modul.

## 1. Hasil yang dituju

Admin toko dapat menyiapkan katalog, menerima stok per lot, memindahkannya ke rak, mengecek nilai persediaan dan mengatur siapa yang boleh mengubah data. Sebelum kasir mulai berjualan, admin juga dapat menyiapkan member, kartu, promo dan referensi pembayaran.

**Uji utama** — Buat jenis, subjenis, supplier dan barang. Catat 12 unit di gudang, pindahkan 5 ke rak lalu kembalikan 2. Setelah muat ulang, gudang menunjukkan 9 dan toko 3. Nilai aset gabungan tidak berubah bila harga tetap. Pengguna tanpa izin mutasi hanya dapat melihat hasilnya.

**Dasar spesifikasi** — 17 screenshot lokal dari [situs referensi](https://dev.my-store.biz.id). Tautan di bawah membuka gambar asli. Susunan layar, label, kolom dan kontrol yang tampak menjadi acuan visual. Sesi login belum dapat diperiksa. Semua perilaku setelah klik, aturan bisnis, izin, ukuran CSS dan tampilan kecil yang tidak terlihat merupakan usulan implementasi. Bagian 9 memuat keputusan yang masih perlu dicocokkan. Gunakan data sintetis untuk pengujian dan batasi akses gambar asli karena memuat identitas.

**Batas tahap pertama** — Seluruh MD01–17 termasuk dalam lingkup. Login, navigasi dan sesi minimum mendukung modul ini. Checkout, order pembelian lengkap, transaksi retur, penukaran poin, integrasi checkout dengan saldo kartu, laporan keuangan dan dashboard analitik ditunda. Sediakan sumber data contoh untuk dependensi tersebut. Tampilkan penjelasan bila tautan integrasi belum tersedia.

## 2. Peta layar dan acuan visual

Urutan mengikuti gambar. Posisi dua menu terakhir di sidebar masih perlu diperiksa. Grid bawaan memakai 4 dari 12 kolom untuk form dan 8 untuk daftar.

| ID | Menu | Judul atau tata letak | Toolbar | Gambar |
|---|---|---|---|---|
| MD01 | Data Barang | Dua panel, input massal, daftar penuh | Khusus | [08.09.11](Screenshot%202026-12-18%20at%2008.09.11.png) |
| MD02 | Data Jenis Barang | Jenis Barang | Standar | [08.11.09](Screenshot%202026-12-18%20at%2008.11.09.png) |
| MD03 | Data Supplier | Data Supplier | Standar | [08.11.17](Screenshot%202026-12-18%20at%2008.11.17.png) |
| MD04 | Data Gudang | Form 8 + catatan 4, daftar penuh | Kolom | [08.11.31](Screenshot%202026-12-18%20at%2008.11.31.png) |
| MD05 | Data Member | Histori di atas form kiri | Cari | [08.11.47](Screenshot%202026-12-18%20at%2008.11.47.png) |
| MD06 | Data Kasir | Form kiri, akun kanan | Kasir | [08.12.13](Screenshot%202026-12-18%20at%2008.12.13.png) |
| MD07 | Data Aset Barang | Ringkasan 3 + tab 9 | Standar 25 | [08.12.36](Screenshot%202026-12-18%20at%2008.12.36.png) |
| MD08 | Data Catatan | Data Catatan | Standar | [08.12.49](Screenshot%202026-12-18%20at%2008.12.49.png) |
| MD09 | Peringatan Stok | Daftar penuh | Kolom | [08.13.00](Screenshot%202026-12-18%20at%2008.13.00.png) |
| MD10 | Tipe Member | Data Tipe Member | Cari | [08.13.09](Screenshot%202026-12-18%20at%2008.13.09.png) |
| MD11 | Hak Akses | Hak Akses | Standar | [08.13.18](Screenshot%202026-12-18%20at%2008.13.18.png) |
| MD12 | Data Jenis Tagihan | Jenis Tagihan | Standar | [08.13.23](Screenshot%202026-12-18%20at%2008.13.23.png) |
| MD13 | Sub Jenis Barang | Sub Jenis Barang | Standar | [08.13.28](Screenshot%202026-12-18%20at%2008.13.28.png) |
| MD14 | Promo & Bonus | Promo 4 + bonus 8, daftar penuh | Kolom | [08.13.38](Screenshot%202026-12-18%20at%2008.13.38.png) |
| MD15 | Lantai | Daftar Lantai kosong | Standar | [08.13.48](Screenshot%202026-12-18%20at%2008.13.48.png) |
| MD16 | Kartu RFID / NFC | Total saldo di atas form kiri | Display | [08.13.59](Screenshot%202026-12-18%20at%2008.13.59.png) |
| MD17 | Jenis Transfer | Jenis Transfer | Standar | [08.14.45](Screenshot%202026-12-18%20at%2008.14.45.png) |

## 3. Spesifikasi UI dan interaksi bersama

### Kerangka desktop

- Gunakan MD02 sebagai patokan pada 1440 × 811 CSS px dengan skala gambar 2×. Sidebar arang #343a40 selebar 250 px, area merek hijau #28a745 setinggi 57 px, logo persegi dan nama toko putih tebal. Avatar bulat, nama, Role miring dan garis pembatas di bawahnya. Identitas mengikuti konfigurasi toko.
- Tampilkan Dashboard lalu folder MASTER DATA hijau dengan chevron. Anak menu berhuruf kapital, lingkaran kosong dan indentasi. Pilihan aktif berwarna #e9ecef dengan centang gelap. Sidebar dapat digulir sendiri. Hamburger menciutkan navigasi, pertahankan menu aktif saat dibuka lagi.
- Bilah putih atas setinggi 57 px. Di kanan ada lonceng Peringatan Stok dengan badge merah jumlah produk dan menu tiga titik untuk akun serta keluar. Klik peringatan membuka MD09. Judul kiri 28 px dan tautan Dashboard biru kanan. Latar #f4f6f9. Footer putih setelah konten, hak cipta di kiri dan versi di kanan.
- Gunakan Source Sans Pro atau sans-serif terdekat. Isi 14–16 px, label tebal, judul kartu 18 px kapital dengan ikon tambah, kalender atau panah sesuai gambar. Kartu putih, radius 4 px, bayangan tipis, garis #dee2e6, padding 20 px, sela 15 px. Ikon minus pada kartu yang mendukungnya melipat isi tanpa membuang isian.
- Input tinggi 38 px, garis #ced4da, fokus biru, kolom otomatis abu muda. Tombol ringkas 31 px, Simpan Data hijau, Ubah kuning #ffc107 teks gelap, Hapus merah #dc3545, aksi utama biru #007bff, informasi #17a2b8, Disable #6c757d. Kelompok aksi menempel di kolom pertama. Pertahankan ikon dan teks sesuai masing-masing gambar.
- Tabel bergaris dengan header putih tebal, panah urut, baris bergantian abu muda dan putih, isi rata atas. Bungkus teks panjang, pertahankan kode lengkap serta nol awal. Harga tabel memakai pemisah ribuan titik, kartu uang memakai Rp. Tanggal daftar DD/MM/YYYY dengan waktu HH:mm bila ada. Zona waktu awal Asia/Jakarta.

### Pola tabel

| Toolbar | Kiri | Tengah | Kanan |
|---|---|---|---|
| Standar | Show 10 entries, MD07 mulai 25 | CSV putih, PDF kuning, Excel hijau, Print toska | Search |
| Kolom | Show 10 entries | show / hide abu-abu lalu empat aksi standar | Search |
| Cari | Kolom Cari data ... selebar kartu dengan tombol kaca pembesar | — | — |
| Kasir | Show 10 | — | Cari nama, username, level... |
| Display | Display 10 | Cari data dan kaca pembesar | — |
| Khusus | Ikuti MD01 | | |

1. Cari setelah jeda 300 ms atau langsung saat Enter. Gabungkan filter dengan logika DAN. Perubahan filter kembali ke halaman pertama. Klik header untuk urutan naik atau turun dengan ID sebagai pembeda nilai sama. Ingat filter dan halaman saat kembali dari edit.
2. Pilihan jumlah 10, 25, 50, 100. Ringkasan jumlah kiri bawah dan Previous, nomor aktif biru, Next kanan bawah. Nonaktifkan batas awal dan akhir. Setelah baris terakhir dihapus, kembali ke halaman valid. Simpan pilihan kolom per akun dan layar.
3. Ekspor semua hasil filter dalam urutan aktif dan kolom terlihat, kecuali aksi dan data rahasia. Print membuka pratinjau dengan nama toko, judul, tanggal dan filter. Cegah rumus spreadsheet dari teks masukan. Saat kosong, tampilkan “No data available in table” seperti MD15. Bila pencarian kosong tampilkan “Data tidak ditemukan” dan Reset filter.

### Siklus form dan aksesibilitas

- Tambah menggunakan form kosong di halaman yang sama. Ubah mengisi form, menggulir ke label pertama dan menampilkan Batal. Batal memulihkan mode tambah. Konfirmasi sebelum membuang perubahan saat berpindah halaman atau memilih baris lain.
- Tandai isian wajib, trim teks, validasi di klien dan server. Tampilkan pesan di bawah input serta fokus ke kesalahan pertama. Contoh “Kode barang sudah digunakan”. Saat menyimpan, kunci tombol dan tampilkan “Menyimpan…”. Sukses mengosongkan form, memperbarui daftar dan menampilkan “Data berhasil disimpan”. Bila filter menyembunyikan data baru, tawarkan Reset filter.
- Hapus meminta konfirmasi dengan nama objek, Batal sebagai fokus awal dan Hapus merah. Tolak penghapusan referensi terpakai dengan alasan spesifik. Arsipkan data berhistori bila didukung. Konflik perubahan mengharuskan muat versi terbaru sebelum menimpa.
- Saat memuat, tampilkan kerangka baris. Saat jaringan gagal, pertahankan isian dan tawarkan Coba lagi. Sesi habis mengarah ke login tanpa menyimpan rahasia. Dialog pencarian memiliki input, hasil berhalaman, Pilih dan Batal. Tab tetap dalam dialog, Esc menutup dan mengembalikan fokus. Semua ikon memiliki nama aksesibel dan tooltip. Umumkan hasil simpan ke pembaca layar.
- Usulan responsif pada 768–991 px menggunakan sidebar overlay dan form di atas tabel. Di bawah 768 px gunakan satu kolom, toolbar membungkus, target sentuh 44 px, dialog layar penuh dan gulir horizontal khusus tabel. Pastikan aksi baris tetap terjangkau. Uji kontras teks 4,5:1 dan fokus keyboard terlihat.

## 4. Katalog dan persediaan

### MD01 · Data Barang

| Posisi | Isi dari kiri ke kanan |
|---|---|
| Kiri 6/12 · Tambah/Ubah Data Barang | Kode Barang otomatis dapat diganti atau dipindai, Nama Barang dua kali lebar kode |
| Baris 2–3 | Jenis Barang dan Sub Jenis Barang, lalu Supplier dan Tenant |
| Baris 4 | Harga Beli, Harga Jual, Margin/Keuntungan (%) |
| Baris 5 | Stok, Potongan Member (%) dan Pajak Penjualan (%) dengan dua persentase awal 0 |
| Baris 6 | Status Stok, Nomor Rak, Status Barang, lalu Simpan Data di bawah kiri |
| Kanan 6/12 · Transfer Stok Barang dari Gudang | Kode Barang dan Lot Number Stok, Jenis Barang dan Supplier, Harga Beli dan Harga Jual, Jumlah Stok dan Potongan Member (%) serta Pajak Penjualan (%) |
| Kanan bawah | Ambil Stok dari Gudang dengan tombol biru Pilih Barang di Gudang, Tarik Stok ke Gudang dengan tombol kuning Pilih Barang di Rak Siap Jual |
| Bawah 12/12 | Input Barang Lebih dari Satu, kemudian List Data Barang |

**Aturan katalog yang diusulkan**

- Wajib kode unik per toko, nama, jenis, kedua harga, status stok dan status barang. Pindai sebagai teks. Subjenis dibatasi oleh jenis dan dihapus dari pilihan saat induk berubah. Supplier dari MD03, tenant dari direktori toko, rak berupa teks. Barang nonaktif tetap bisa ditelusuri. Status stok membedakan barang yang stoknya dilacak dan tidak dilacak.
- Harga tidak negatif. Margin = (jual − beli) / jual × 100. Beli 1.000 dan jual 1.500 menghasilkan 33,33%. Bila margin terakhir diedit, hitung jual = beli / (1 − margin / 100), bulatkan ke rupiah terdekat. Tolak input margin ≥100% untuk perhitungan balik. Jual nol menampilkan margin “—”. Peringatkan bila jual di bawah beli. Potongan dan pajak 0–100.
- Stok awal masuk ke rak satu kali. Perubahan saldo sesudahnya membutuhkan izin koreksi, alasan dan catatan selisih. Jangan mengulang stok awal saat hanya mengganti nama. Stok historis negatif tetap tampil dan ditandai untuk ditinjau.

**Mutasi dua arah**

1. Pilih barang lalu lot yang sesuai atau gunakan pencarian Ambil Stok untuk mengisi keduanya. Tampilkan sisa lot. Jenis, supplier, harga, potongan dan pajak otomatis hanya baca. Tombol “Transfer ke stok siap jual” aktif setelah jumlah valid.
2. Untuk Tarik Stok, cari barang di rak, pilih lot asal atau tujuan yang sesuai dan masukkan jumlah. Tampilkan lokasi sumber, tujuan serta saldo sebelum dan sesudah dalam konfirmasi.
3. Hanya barang terlacak yang dapat dipindahkan. Jumlah harus positif dan ≤ saldo sumber. Periksa ulang saldo saat konfirmasi. Simpan pengurangan dan penambahan dalam satu transaksi dengan ID permintaan unik. Jika gagal, kedua saldo tetap. Contoh pesan “Stok lot tersisa 3. Kurangi jumlah transfer.”
4. Perbarui daftar, MD04, MD07, MD09 dan badge. Simpan pelaku, waktu, barang, lot, arah, jumlah dan saldo awal/akhir. Mutasi internal tidak menambah nilai persediaan pada harga yang sama.

**Input massal**

- Header memuat Unduh Format Input Barang berwarna hijau dan Unduh Data Barang Sesuai Format berwarna biru. Area tempel tinggi sekitar 250 px, lalu Simpan Data. Terima salinan baris Excel dipisah tab. Sesuai petunjuk gambar, maksimal 99 baris tanpa kode. Data berkode tidak terkena batas 99 dan diproses bertahap.
- Usulan urutan templat mengikuti form kiri dari kode sampai status barang. Beri contoh dan petunjuk format angka. Kedua unduhan harus dapat ditempel ulang. Baris tanpa kode mendapat kode unik. Bila ada kode kosong batasi batch campuran hingga 99 baris. Abaikan baris kosong.
- Simpan Data membuka pratinjau jumlah baru, perubahan dan kesalahan per baris/kolom. Tolak kode berulang dalam batch dan referensi tidak dikenal. Kode yang sudah ada memerlukan konfirmasi pembaruan dan izin ubah. Stok lama tetap kecuali melalui koreksi berizin. Izinkan perbaikan sebelum konfirmasi. Simpan seluruh batch secara atomik dan cegah duplikasi saat kirim ulang.

**List Data Barang**

- Header kanan memuat dropdown Data Timbangan dan Export & Bulk Data. Usulan isi awal berupa unduh daftar barang timbang serta ekspor hasil dan akses input massal. Format perangkat dan opsi asli menunggu verifikasi.
- Toolbar berurutan Display, Show/Hide Kolom, Pilih Lantai, Pilih Supplier, Pilih Jenis Barang, Cari data dan kaca pembesar. Cari kode atau nama. Reset Sort hanya membatalkan pengurutan. Footer Total di kiri, nomor halaman dengan elipsis di kanan.
- Kolom terlihat berupa aksi, Kode, Nama Barang, Jenis, Sub Jenis, Supplier, Beli, Jual, Margin (%), Stok, Konversi Dus, Member (%). Sisi kanan gambar terpotong. Usulan kolom tambahan berupa pajak, rak, tenant dan status. Konversi dus opsional bernilai positif.
- Image membuka pratinjau, unggah, ganti atau hapus foto dengan konfirmasi. Usulan biru bila kosong, hijau bila tersedia. Terima JPEG/PNG maksimal 2 MB dengan validasi isi. Ubah dan Hapus mengikuti pola bersama.

### MD04 · Data Gudang

Form kiri berisi Lot Number otomatis hanya baca dan Barang dengan ikon pencarian. Baris kedua berisi Harga Beli, Harga Jual otomatis dari barang dan Stok awal 0. Simpan Data mencatat lot unik untuk barang terpilih dengan jumlah positif. Kartu Catatan Gudang kanan menjelaskan alternatif lewat order/pembelian dan tombol ORDER BARANG SEKARANG. Saat modul order belum aktif, tampilkan status tersebut.

Daftar memuat Ubah/Hapus, Lot Number, Barang, Harga dengan beli dan jual bertumpuk, Stok, Tgl.Stok. Cari menurut kode, nama dan lot. Lot yang sudah bergerak tidak boleh diganti barangnya atau dihapus. Koreksi melalui selisih tercatat. Dua penerimaan barang sama membentuk dua lot terpisah.

### MD07 · Aset Barang

Kiri berisi 14 kartu vertikal. Empat toska untuk toko dan empat hijau untuk gudang masing-masing menampilkan stok, harga jual, HPP dan margin harga. Dua kuning menampilkan stok retur dan nilai retur. Empat netral menampilkan total stok, harga jual, HPP dan margin harga. Gunakan ikon besar kiri dan nilai tebal kanan.

Kanan berisi tab Aset Stok Siap Jual sebagai awal, Aset Stok Gudang dan Aset Stok Retur. Tabel awal berisi Kode, Barang, Jenis, Harga Beli, Stok, Sub Total. Subtotal = harga beli × stok. Footer menjumlahkan stok dan subtotal halaman aktif. Usulan tab lain menggunakan struktur sama dengan tambahan lot untuk gudang. Kartu tetap mencakup seluruh lokasi yang diizinkan saat tabel difilter.

Usulan perhitungan mengikuti angka contoh. Jumlahkan kuantitas × harga per lot untuk nilai jual dan HPP, lalu kurangi HPP dari nilai jual untuk margin nominal. Pada gambar, total stok = 142.195 + 144 + 2 retur = 142.341. Nilai retur Rp30.860 masuk ke kedua total berikut.

- Harga jual = 2.830.305.822 + 1.331.700 + 30.860 = 2.831.668.382.
- HPP = 1.805.049.618 + 1.099.391 + 30.860 = 1.806.179.869.
- Margin = 2.831.668.382 − 1.806.179.869 = 1.025.488.513. Retur tidak menambah margin.

Pertahankan presisi pecahan hingga tahap tampilan.

### MD09 · Peringatan Stok Barang

Satu kartu Data Barang dengan Stok Menipis dapat dilipat. Kolom Kode, Barang, Jenis, Supplier, Beli, Jual, Stok, Member (%), Pajak (%) dan Status. Tampilkan catatan merah miring di bawah supplier bila belum pernah memakai fitur order. Bedakan pajak kosong “Belum ada” dari 0.

Usulan awal menghitung satu kali per barang aktif terlacak dengan stok rak ≤ ambang toko, termasuk nol dan negatif. Ambang contoh 2 untuk pengujian. Badge menghitung semua hasil sebelum pencarian. Uji stok 3 → 2 → 3 membuat badge bertambah lalu berkurang satu.

## 5. Referensi pendukung

Semua layar berikut memakai Simpan Data, Ubah dan Hapus. MD15 hanya memperlihatkan keadaan kosong sehingga aksi barisnya merupakan usulan. Nama wajib dan unik setelah normalisasi spasi serta kapitalisasi, kecuali nama supplier yang boleh sama bila kontak berbeda.

| ID | Form sesuai urutan | Kolom setelah aksi | Aturan dan hasil |
|---|---|---|---|
| MD02 | Jenis Barang | ID, Jenis Barang | Muncul di MD01, MD13, MD15. Tolak hapus jika memiliki anak atau barang |
| MD03 | Nama Supplier, Alamat Lengkap multiline, No. Handphone | ID, Nama, Alamat, No.HP | Simpan telepon sebagai teks agar 0 awal dan + tetap ada. Cari nama, alamat atau nomor |
| MD08 | Catatan, Tanggal dengan kalender dan jam | Tanggal, Catatan, User | Isi dan tanggal wajib, waktu awal sekarang. User dari sesi, nama catatan tidak perlu unik. Batasi edit ke penulis atau admin |
| MD12 | Jenis Tagihan | ID, Jenis Tagihan | Referensi tagihan mendatang, misalnya hutang barang |
| MD13 | Sub Jenis Barang, pilih Jenis Barang | ID, Sub Jenis Barang, Jenis Barang | Induk wajib. Nama unik per induk. Cegah pindah induk bila relasi barang akan menjadi tidak valid |
| MD15 | Nama Lantai, Jenis Barang | Nama, Jenis Barang | Usulan pilih banyak jenis. Filter lantai MD01 mengambil gabungan barang dari jenis terpilih tanpa duplikasi |
| MD17 | Jenis Transfer | ID, Jenis Transfer | Referensi pembayaran seperti QRIS, EDC dan Transfer Bank. Terpisah dari perpindahan stok |

## 6. Pelanggan, kartu dan promo

### MD10 · Data Tipe Member

Kiri berisi Nama Tipe Member, Potongan (%) dan Konversi perpoin (Rp.) lalu Simpan Data. Kanan berisi Ubah/Hapus, Tipe, Potongan (%) dan Konversi Poin (Rp.). Nama wajib unik, potongan 0–100, nilai per poin berupa rupiah ≥0. Usulan 0 berarti konversi belum aktif. Perubahan tipe tidak mengubah histori poin. Tolak hapus tipe yang masih terhubung ke member.

### MD05 · Data Member

- Histori Poin di atas form dimulai dengan “Klik detail untuk menampilkan histori poin disini”. Pilih ikon detail biru untuk menampilkan nama, waktu, referensi, perubahan dan saldo berjalan. Saat berpindah member, kosongkan histori lama hingga respons yang sesuai tiba. Tampilkan “Belum ada riwayat poin” bila kosong.
- Form member berisi nama lengkap, alamat, nomor HP, tipe member dan potongan. Kode member dibuat otomatis. Pilihan tipe menetapkan potongan awal. Pendaftaran kartu dilakukan di MD16.
- Daftar member menampilkan ID kartu dan saldo bagi pengguna yang memiliki izin melihat kartu. Poin dan saldo rupiah dicatat terpisah.

### MD16 · Kartu RFID / NFC

**Perubahan dari screenshot** — Gunakan ID kartu sebagai pengenal. Saldo rupiah tersimpan secara terpusat di database toko. Reader yang bertindak sebagai keyboard mengisi ID lalu mengirim Enter. Pengguna juga dapat mengetik ID manual. Nol di depan tetap disimpan. Sistem tidak menulis uang ke cip dan memerlukan koneksi ke aplikasi.

1. Pilih member terdaftar, masukkan ID kartu unik, PIN enam digit beserta konfirmasinya dan status. Satu member memiliki satu kartu. ID dan pemilik dikunci setelah pendaftaran. Kartu baru bersaldo Rp0. Perubahan PIN memerlukan password akun.
2. Pindai ID atau klik Saldo. Tampilkan nama, kode member, ID kartu, status, saldo dan maksimal 50 transaksi terbaru. Batasi transaksi pada pengguna dengan izin lihat serta mutasi kartu. Full Administrator memiliki kedua izin.
3. Isi Saldo memerlukan nominal positif dan konfirmasi penerimaan uang. Referensi bersifat opsional. Bayar memerlukan nominal positif, nomor struk unik dan PIN. Petugas mencatat pembayaran manual sampai integrasi checkout tersedia.
4. Periksa status aktif, revisi dan saldo dalam transaksi database dengan penguncian baris. Simpan petugas, waktu, nominal, referensi dan saldo awal serta akhir. Permintaan ulang dengan token sama hanya diproses sekali. Batasi percobaan PIN salah. Tolak hapus kartu berhistori dan gunakan Nonaktif untuk memblokir transaksi.
5. Uji ID 000123, isi Rp50.000 lalu bayar Rp12.500. Saldo menjadi Rp37.500. PIN salah, struk berulang, nominal berlebih atau kartu nonaktif tidak boleh mengubah saldo.

### MD14 · Promo & Bonus

Kartu kiri Data Promo berisi Kode Promo terisi awal, Minimal Belanja dan Tanggal Berlaku dengan kalender “Berlaku sampai”. Kanan Data Bonus berisi Kode Bonus otomatis, Barang dengan pencarian, Harga Beli, Harga Jual, Jumlah Bonus awal 0 dan tombol Simpan Data Bonus dan Promo. Simpan kedua bagian bersamaan.

Daftar menggunakan dua tingkat header. Setelah Ubah/Hapus, kelompok Data Bonus berisi Barang, Harga, Jumlah, Tanggal. Kelompok Data Promo berisi Sampai, Min. Belanja, Terpakai, Dikasir, Dihold, Kode. Tampilkan beli dan jual bertumpuk. Penghitung hanya baca dari transaksi, awal 0.

Usulan satu kode unik untuk satu barang bonus aktif. Harga dan minimal belanja ≥0, jumlah >0, tanggal mulai hari pembuatan, berlaku hingga akhir tanggal pilihan waktu toko. Tolak akhir sebelum mulai. Promo terpakai tidak boleh dihapus atau diubah retroaktif. Pembuatan promo tidak memotong stok. Uji kelayakan dengan nilai tepat di ambang, satu rupiah di bawahnya dan sehari setelah berakhir.

## 7. Akun dan hak akses

### MD11 · Hak Akses

Form Hak Akses berisi nama unik dan Simpan Data. Daftar berisi Role toska, Ubah, Hapus, ID, Hak Akses, Permission dengan status Ada atau Belum Ada. Usulan Role membuka dialog matriks menu × tindakan, pilihan per baris dan Simpan/Batal. Izin baru kosong. Memilih ubah sekaligus mengaktifkan lihat. Setelah simpan perbarui status dan evaluasi ulang sesi terkait. Larang penghapusan level terpakai atau pencabutan admin aktif terakhir.

### MD06 · Data Kasir

Nama Kasir, No. Handphone, Username, Password, Level dari MD11 dan Simpan Data. Daftar Ubah, Disable abu-abu, Hapus, Nama, No.HP, Username, Level. Username unik tanpa membedakan kapital. Wajib nama, username, level dan password saat tambah. Saat ubah biarkan password kosong untuk mempertahankan yang lama. Disable meminta konfirmasi, memutus sesi dan berubah menjadi Enable. Cegah penonaktifan diri sendiri. Akun dengan riwayat hanya dapat dinonaktifkan.

### Matriks izin awal yang diusulkan

| Akses | Full Administrator | Petugas stok | Kasir Tenant |
|---|---|---|---|
| Katalog dan referensi barang | Semua | Lihat, tambah, ubah | Lihat barang tenant tanpa HPP |
| Gudang, aset, peringatan | Semua | Lihat, terima, transfer | Tanpa akses |
| Tipe dan member | Semua | Tanpa akses | Cari member terbatas |
| Catatan | Semua | Milik sendiri | Milik sendiri |
| Promo, tagihan dan transfer | Semua | Tanpa akses | Lihat |
| Kartu, akun dan izin | Semua | Tanpa akses | Tanpa akses |
| Ekspor, impor, koreksi, hapus | Sesuai aturan integritas | Tanpa akses | Tanpa akses |

Batasi tiap permintaan berdasarkan toko, tenant dan izin tindakan. Sembunyikan menu serta tombol terlarang dan tolak akses langsung dengan 403. Jangan kirim HPP atau identitas lengkap jika tidak diizinkan. Samarkan NIK, nomor dan tag bagi pengguna terbatas. Simpan hash adaptif untuk password dan PIN, batasi percobaan login serta jangan mencatat rahasia di log, ekspor atau histori.

## 8. Rencana pengerjaan dan penerimaan

### Urutan implementasi

| Tahap | Dependensi dan pekerjaan | Syarat selesai |
|---|---|---|
| A | Data toko dan tenant contoh, sesi, kerangka, tabel, MD11 dan MD06 | Login, navigasi, pembatasan akses dan Disable berfungsi |
| B | MD02, MD03, MD13, MD15, MD12, MD17, MD08 | Form bersama, pencarian, ekspor dan integritas relasi lulus uji |
| C | MD01 katalog, gambar, filter dan input massal | Buat satuan dan tempel data, unduh ulang tanpa kehilangan kode |
| D | MD04, mutasi MD01, MD07 dan MD09 | Saldo, nilai aset dan badge konsisten setelah transaksi serentak |
| E | MD10, MD05, MD16 dan MD14 | Histori, tag, izin identitas dan validasi promo teruji |
| F | Perbandingan gambar, pengujian perangkat, keamanan dan performa | Seluruh 17 layar dan skenario berikut diterima |

### Kontrak data minimum

- Gunakan ID internal stabil, ID toko, waktu buat/ubah, pelaku dan versi untuk data yang dapat diubah. Pisahkan kode yang terlihat dari ID. Terapkan keunikan di basis data. Gunakan desimal tetap untuk kuantitas dan uang. Hindari pembulatan di setiap langkah.
- Jenis memiliki banyak subjenis. Lantai terhubung ke jenis. Barang merujuk jenis, subjenis opsional, supplier, tenant dan foto. Barang memiliki banyak lot. Saldo dibedakan per lokasi dan lot, dengan riwayat pergerakan yang dapat direkonsiliasi. Aset dan peringatan membaca sumber saldo yang sama.
- Tipe memiliki banyak member. Riwayat poin merujuk member. Kartu memiliki identitas dan referensi saldo tersendiri. Jangan otomatis menggabungkan kartu dan member berdasarkan nama. Promo merujuk barang bonus. Akun merujuk level dan izin. Catatan menyimpan penulis.
- Audit mencatat perubahan penting termasuk hak akses, impor, mutasi dan koreksi dengan waktu, pelaku, objek serta ringkasan sebelum/sesudah yang disamarkan. Daftar besar memakai pencarian, pengurutan dan paginasi di server. Target awal p95 respons daftar ≤1 detik pada 10.000 barang dalam lingkungan uji.

### Daftar uji penerimaan

- [ ] UI01 Bandingkan setiap layar dengan gambar tertaut pada ukuran konten yang sama. Abaikan bingkai transparan, thumbnail sistem, nilai dinamis dan data pribadi. Periksa posisi panel, urutan kolom, ikon, warna, tinggi kontrol, lebar sidebar dan footer. Target selisih posisi elemen utama ≤4 CSS px pada desktop.
- [ ] UI02 Uji 1440, 1024, 768 dan 390 px. Tidak ada tombol terpotong atau gulir horizontal seluruh halaman. Selesaikan tambah, ubah, batal dan pencarian dengan keyboard.
- [ ] UI03 Uji daftar kosong MD15, hasil nihil, muat lambat, putus jaringan, kirim ganda dan sesi berakhir. Periksa halaman terakhir, ekspor lintas halaman dan kolom tersembunyi.
- [ ] CAT01 Ganti jenis sesudah memilih subjenis. Pilihan lama kosong. Tolak kode duplikat dan hapus supplier terpakai. Kode 00017 tetap utuh setelah ekspor/impor.
- [ ] CAT02 Uji 99 dan 100 baris tanpa kode serta 100 berkode. Hanya batch kedua ditolak karena batas. Kesalahan baris terakhir tidak menyimpan data parsial.
- [ ] STK01 Jalankan skenario bagian 1. Dua pengguna memindahkan masing-masing 7 dari lot berisi 9 bersamaan. Hanya satu berhasil, tersisa 2. Pengulangan permintaan sukses tidak menggandakan mutasi.
- [ ] STK02 Cocokkan empat total MD07 dengan contoh, termasuk retur, lalu uji jumlah pecahan dan peringatan di batas ambang.
- [ ] CRM01 Uji dua member dengan tag sama, ganti histori dengan cepat, coba hapus tipe terpakai, uji isi saldo dan bayar dengan PIN dan pastikan PIN tetap rahasia.
- [ ] PRM01 Simpan promo dengan jumlah nol atau tanggal lampau. Kedua bagian harus ditolak. Promo valid muncul sekali dengan penghitung nol.
- [ ] IAM01 Uji akses lintas tenant, permintaan langsung tanpa hak, akun nonaktif dan admin terakhir. Pastikan catatan memiliki nama penulis dari sesi.
- [ ] QA01 Simpan bukti per layar memakai data sintetis, hasil pengujian dan daftar penyimpangan yang disetujui. Rilis setelah tidak ada cacat yang menyebabkan kehilangan data, salah saldo atau kebocoran akses.

## 9. Verifikasi sebelum menyatakan tampilan dan perilaku identik

| Prioritas | Yang belum terlihat | Cara memastikannya |
|---|---|---|
| Sebelum finalisasi katalog | Opsi status, tenant, format impor, konversi dus, menu timbangan, kolom kanan dan arti warna Image | Periksa dropdown, templat unduhan, modal serta tabel yang digulir ke kanan |
| Sebelum finalisasi stok | Kebijakan negatif, ambang, valuasi lot, pembulatan dan retur | Bandingkan contoh per lot dan hasil kartu pada toko uji terisolasi |
| Sebelum finalisasi pelanggan | Bagian bawah form member, ikon hijau, aturan diskon, reader RFID dan PIN | Periksa form penuh, tooltip serta alur pemindai dengan kartu uji |
| Sebelum finalisasi izin dan promo | Isi Role, level nyata, arti Dikasir/Dihold dan aturan edit | Tinjau dialog serta status dengan akun uji berizin berbeda |
| Sebelum persetujuan visual | Sidebar setelah Lantai, font asli, menu tiga titik, mode edit, dialog, notifikasi dan perangkat kecil | Ambil acuan tambahan dari sesi demo tanpa mengubah data bersama |

Setiap temuan baru memperbarui spesifikasi layar dan uji terkait. Gunakan screenshot sebagai acuan jika ada perbedaan visual dengan perkiraan CSS di dokumen ini.
