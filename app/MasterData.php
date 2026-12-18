<?php

namespace App;

class MasterData
{
    const MENU = ['barang' => 'Data Barang', 'jenis' => 'Data Jenis Barang', 'supplier' => 'Data Supplier', 'gudang' => 'Data Gudang', 'member' => 'Data Member', 'kasir' => 'Data Kasir', 'aset' => 'Data Aset Barang', 'catatan' => 'Data Catatan', 'peringatan' => 'Peringatan Stok', 'tipe' => 'Tipe Member', 'akses' => 'Hak Akses', 'tagihan' => 'Data Jenis Tagihan', 'sub' => 'Sub Jenis Barang', 'promo' => 'Promo & Bonus', 'lantai' => 'Lantai', 'nfc' => 'Kartu RFID / NFC', 'transfer' => 'Jenis Transfer'];

    // label, control, required marker
    const FIELDS = [
        'barang' => ['code' => 'Kode Barang|text|1', 'name' => 'Nama Barang|text|1', 'jenis' => 'Jenis Barang|jenis|1', 'sub' => 'Sub Jenis Barang|sub', 'supplier' => 'Supplier|supplier', 'tenant' => 'Tenant|tenant|1', 'cost' => 'Harga Beli|money|1', 'price' => 'Harga Jual|money|1', 'margin' => 'Margin/Keuntungan (%)|margin', 'stock' => 'Stok|qty|1', 'discount' => 'Potongan Member (%)|percent', 'tax' => 'Pajak Penjualan (%)|percent', 'tracked' => 'Status Stok|tracking|1', 'rack' => 'Nomor Rak', 'status' => 'Status Barang|status|1', 'box' => 'Konversi Dus|box'],
        'jenis' => ['name' => 'Jenis Barang|text|1'],
        'supplier' => ['name' => 'Nama Supplier|text|1', 'address' => 'Alamat Lengkap|textarea', 'phone' => 'No. Handphone|tel'],
        'gudang' => ['code' => 'Lot Number|auto|1', 'barang' => 'Barang|barang|1', 'cost' => 'Harga Beli|readonly', 'price' => 'Harga Jual|readonly', 'stock' => 'Stok|qty|1', 'reason' => 'Alasan Koreksi'],
        'member' => ['name' => 'Nama Lengkap|text|1', 'address' => 'Alamat Lengkap|textarea', 'phone' => 'No. Handphone|tel', 'tipe' => 'Tipe Member|tipe|1', 'discount' => 'Potongan Member (%)|percent'],
        'kasir' => ['name' => 'Nama Kasir|text|1', 'phone' => 'No. Handphone|tel', 'username' => 'Username|text|1', 'password' => 'Password|password', 'role' => 'Level|roles|1', 'tenant' => 'Tenant|tenant|1'],
        'catatan' => ['name' => 'Catatan|textarea|1', 'date' => 'Tanggal|datetime-local|1'],
        'tipe' => ['name' => 'Nama Tipe Member|text|1', 'discount' => 'Potongan (%)|percent|1', 'rate' => 'Konversi perpoin (Rp.)|money|1'],
        'akses' => ['name' => 'Hak Akses|text|1'],
        'tagihan' => ['name' => 'Jenis Tagihan|text|1'],
        'sub' => ['name' => 'Sub Jenis Barang|text|1', 'jenis' => 'Jenis Barang|jenis|1'],
        'promo' => ['code' => 'Kode Promo|text|1', 'minimum' => 'Minimal Belanja|money|1', 'until' => 'Tanggal Berlaku|date|1', 'bonus' => 'Kode Bonus|auto|1', 'barang' => 'Barang|barang|1', 'cost' => 'Harga Beli|money|1', 'price' => 'Harga Jual|money|1', 'amount' => 'Jumlah Bonus|qty|1'],
        'lantai' => ['name' => 'Nama Lantai|text|1', 'groups' => 'Jenis Barang|groups|1'],
        'nfc' => ['code' => 'ID Kartu RFID / NFC|text|1', 'member' => 'Member|member|1', 'pin' => 'PIN Kartu|password', 'pin_confirmation' => 'Konfirmasi PIN|password', 'status' => 'Aktif|status|1'],
        'transfer' => ['name' => 'Jenis Transfer|text|1'],
    ];

    const OPTIONS = ['tracking' => ['Stok', 'Nonstok'], 'status' => ['Aktif', 'Nonaktif'], 'tenant' => ['Toko', 'Cabang'], 'card' => ['Branding Card', 'Other Card']];

    const ACTIONS = ['lihat', 'tambah', 'ubah', 'hapus', 'ekspor', 'mutasi', 'impor', 'koreksi'];

    public static function allowed(string $kind, string $action = 'lihat'): bool
    {
        return auth()->user()->hasRole('Full Administrator') || auth()->user()->can("$kind.$action");
    }
}
