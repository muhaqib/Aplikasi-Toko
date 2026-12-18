<?php

namespace Database\Seeders;

use App\MasterData as M;
use App\Models\User;
use App\TradeCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (M::MENU as $k => $label) {
            foreach (M::ACTIONS as $a) {
                Permission::findOrCreate("$k.$a");
            }
        }
        $admin = Role::findOrCreate('Full Administrator');
        foreach (['Petugas Stok' => ['barang', 'jenis', 'sub', 'lantai', 'supplier', 'gudang', 'aset', 'peringatan', 'catatan'], 'Kasir Tenant' => ['barang', 'member', 'promo', 'tagihan', 'transfer', 'catatan']] as $role => $modules) {
            $r = Role::findOrCreate($role);
            if (! $r->permissions()->exists()) {
                foreach ($modules as $k) {
                    $r->givePermissionTo("$k.lihat");
                    if ($k === 'catatan' || ($role === 'Petugas Stok' && ! in_array($k, ['aset', 'peringatan']))) {
                        $r->givePermissionTo("$k.tambah", "$k.ubah");
                    }
                }
                if ($role === 'Petugas Stok') {
                    $r->givePermissionTo('barang.mutasi');
                }
            }
        }
        TradeCatalog::permissions();
        if (! User::exists()) {
            $password = Str::password(18, symbols: false);
            $user = User::forceCreate(['name' => 'Admin Toko', 'username' => 'admin', 'email' => 'admin@toko.test', 'password' => $password]);
            $user->assignRole($admin);
            if (app()->environment('local')) {
                $this->command->info('Login awal admin / '.$password);
            }
        }
    }
}
