<?php

namespace App;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class TradeCatalog
{
    const SALES = ['kasir' => 'App Kasir', 'pembelian' => 'Order/Pembelian', 'saldo' => 'Saldo Awal', 'lain' => 'Transaksi Lain', 'supplier' => 'Tagihan Supplier', 'piutang' => 'Tagihan Penjualan', 'retur' => 'Retur Penjualan', 'brankas' => 'Kas Brankas', 'bank' => 'Rekening Bank', 'tagihan' => 'Tagihan Lain', 'hold' => 'Transaksi Hold', 'transfer' => 'Transfer Stok', 'request' => 'Request Transfer', 'opname' => 'Stok Opname', 'retur-beli' => 'Retur Pembelian / Transfer', 'ongkir' => 'Ongkos Kirim', 'cart' => 'Hapus Cart', 'pin' => 'Input PIN', 'kinerja' => 'Kinerja Pelanggan', 'dpc' => 'Promo DPC', 'po' => 'Rekap PO'];

    const REPORTS = ['jurnal' => 'Jurnal Transaksi', 'struk' => 'Struk Penjualan', 'dana' => 'Dana Transfer', 'penjualan' => 'Jurnal Penjualan', 'laba' => 'Laporan Laba Rugi', 'rincian' => 'Rincian Laporan', 'neraca' => 'Neraca', 'kasir' => 'Laporan Kasir', 'moving' => 'Laporan Moving', 'lantai' => 'Penjualan Perlantai', 'tenant' => 'Laporan Tenant', 'nfc' => 'Laporan NFC', 'hasil' => 'Laporan Bagi Hasil'];

    const OPERATIONS = [

        'grafik' => ['barang' => 'Per-Barang', 'bulan' => 'Per-Bulan', 'tahun' => 'Per-Tahun'],
        'karyawan' => ['data' => 'Data Karyawan', 'absensi' => 'Data Absensi', 'gaji' => 'Gaji Karyawan', 'jabatan' => 'Jabatan Karyawan', 'akun' => 'Akun Gaji', 'kasbon' => 'Kasbon'],
        'biaya' => ['jenis' => 'Jenis Biaya', 'data' => 'Data Biaya'],
        'pengaturan' => ['struk' => 'Pengaturan Struk', 'barcode' => 'Print Barcode', 'member' => 'Print Member Card', 'backup' => 'Backup Database', 'pricetag' => 'Cetak Pricetag'],
        'histori' => ['log' => 'Histori'],
        'aktiva' => ['jenis' => 'Jenis Aktiva Tetap', 'nilai' => 'Nilai Aktiva Tetap'],
    ];

    public static function operationsPermissions(): void
    {
        foreach (self::OPERATIONS as $group => $items) {
            foreach ($items as $kind => $label) {
                foreach (self::operationsRights($group) as $right) {
                    Permission::findOrCreate("$group-$kind.$right");
                }
            }
        }
    }

    public static function operationsRights(string $group): array
    {
        if ($group === 'histori') {
            return ['lihat'];
        }
        if ($group === 'pengaturan') {
            return ['lihat', 'ubah', 'ekspor'];
        }

        return $group === 'grafik' ? ['lihat', 'ekspor'] : ['lihat', 'buat', 'ubah', 'hapus', 'ekspor'];
    }

    const GROUPS = ['master' => MasterData::MENU, 'transaksi' => self::SALES, 'laporan' => self::REPORTS] + self::OPERATIONS;

    const RIGHTS = ['lihat', 'buat', 'setujui', 'batal', 'ekspor'];

    public static function can(string $area, string $slug, string $action = 'lihat'): bool
    {
        if ($area === 'pengaturan' && $slug === 'backup') {
            return auth()->user()->hasRole('Full Administrator');
        }

        return auth()->user()->hasRole('Full Administrator') || auth()->user()->can("$area-$slug.$action");
    }

    public static function groups(): array
    {
        $groups = [];
        foreach (self::GROUPS as $area => $items) {
            $groups[$area] = array_filter($items, fn ($v, $k) => $area === 'master' ? MasterData::allowed($k) : self::can($area, $k), ARRAY_FILTER_USE_BOTH);
        }

        return $groups;
    }

    public static function permissions(): void
    {
        foreach (['transaksi' => self::SALES, 'laporan' => self::REPORTS] as $area => $menus) {
            foreach ($menus as $slug => $label) {
                foreach ($area === 'laporan' ? ['lihat', 'ekspor'] : self::RIGHTS as $action) {
                    $p = Permission::findOrCreate("$area-$slug.$action");
                    if (in_array($action, ['lihat', 'buat'])) {
                        foreach (['Kasir Tenant' => ['transaksi-kasir', 'transaksi-saldo', 'transaksi-hold', 'laporan-struk'], 'Petugas Stok' => ['transaksi-request', 'transaksi-opname', 'transaksi-po']] as $name => $modules) {
                            if (in_array("$area-$slug", $modules)) {
                                Role::findOrCreate($name)->givePermissionTo($p);
                            }
                        }
                    }
                }
            }
        }
    }
}
