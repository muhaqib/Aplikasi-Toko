<?php

use App\MasterData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed();
    $this->admin = User::first();
    $this->actingAs($this->admin);
});
it('renders every master page', function () {
    foreach (MasterData::MENU as $k => $label) {
        $response = $this->get('/master/'.$k)->assertOk()->assertSee($label);
    }
});
it('receives and transfers stock in both directions once', function () {
    $this->postJson('/master/jenis', ['name' => 'Minuman'])->assertOk();
    $this->postJson('/master/barang', ['name' => 'Kopi', 'code' => '0001', 'jenis' => 1, 'tenant' => 'Toko', 'stock' => 0, 'cost' => 1000, 'price' => 1500, 'tracked' => 'Stok', 'status' => 'Aktif'])->assertOk();
    $this->postJson('/master/gudang', ['code' => 'LOT1', 'barang' => 2, 'stock' => 12])->assertOk();
    $move = ['op' => 'move', 'balance' => 1, 'token' => Str::uuid()->toString(), 'amount' => 5, 'direction' => 'in'];
    $this->postJson('/master/barang', $move)->assertOk();
    $this->postJson('/master/barang', $move)->assertOk();
    $this->postJson('/master/barang', array_replace($move, ['token' => Str::uuid()->toString(), 'amount' => 2, 'direction' => 'out']))->assertOk();
    $this->postJson('/master/barang', array_replace($move, ['token' => Str::uuid()->toString(), 'amount' => 10]))->assertUnprocessable();
    $this->assertDatabaseHas('balances', ['shelf' => 3, 'warehouse' => 9]);
    $this->postJson('/master/jenis', ['id' => 1, 'revision' => 1, 'op' => 'delete'])->assertUnprocessable();
    $this->get('/master/aset')->assertOk()->assertSee('Kopi');
});
it('blocks cashier from stock mutations and access management', function () {
    $u = User::factory()->create();
    $u->assignRole('Kasir Tenant');
    $this->actingAs($u->refresh());
    $this->get('/master/akses')->assertForbidden();
    $this->postJson('/master/barang', ['op' => 'move'])->assertForbidden();
    $this->get('/master/barang')->assertOk();
});
it('protects the last admin', function () {
    $this->postJson('/master/kasir', ['id' => $this->admin->id, 'revision' => 1, 'op' => 'toggle'])->assertUnprocessable();
});
it('handles login and blocks disabled accounts', function () {
    auth()->logout();
    $this->get('/login')->assertOk();
    $this->post('/login', ['username' => 'adminmawa', 'password' => 'admin123'])->assertRedirect('/');
    $this->assertAuthenticated();
    $this->post('/logout');
    $this->admin->forceFill(['active' => false])->save();
    $this->postJson('/login', ['username' => 'adminmawa', 'password' => 'admin123'])->assertUnprocessable();
});
it('handles batch limits and rolls back invalid imports', function () {
    $this->postJson('/master/jenis', ['name' => 'Jenis'])->assertOk();
    $items = collect(range(1, 100))->map(fn ($n) => ['name' => 'Barang '.$n, 'jenis' => 1, 'tenant' => 'Toko', 'stock' => 1, 'cost' => 100, 'price' => 120, 'tracked' => 'Stok', 'status' => 'Aktif']);
    $send = fn ($items) => $this->postJson('/master/barang', ['op' => 'import', 'token' => Str::uuid()->toString(), 'items' => $items]);
    $send($items)->assertUnprocessable();
    $send($items->take(99))->assertOk();
    $send($items->map(fn ($r, $i) => $r + ['code' => '000'.$i]))->assertOk();
    $send([$items[0], []])->assertUnprocessable();
    $this->assertDatabaseCount('balances', 199);
});
it('saves related data, hashes pins and prevents duplicate tags', function () {
    foreach ([
        'jenis' => ['name' => 'Minuman'],
        'sub' => ['name' => 'Teh', 'jenis' => 1],
        'lantai' => ['name' => 'Utama', 'groups' => [1]],
        'supplier' => ['name' => 'Distributor', 'phone' => '0812'],
        'tipe' => ['name' => 'VIP', 'discount' => 5, 'rate' => 250],
        'member' => ['name' => 'Rina', 'tipe' => 5, 'tag' => '00009'],
        'nfc' => ['member' => 6, 'code' => '001', 'pin' => '120901', 'pin_confirmation' => '120901', 'status' => 'Aktif'],
        'catatan' => ['name' => 'Cek rak', 'date' => '2026-12-18T09:00'],
        'barang' => ['name' => 'Teh', 'code' => '0001', 'jenis' => 1, 'sub' => 2, 'supplier' => 4, 'tenant' => 'Toko', 'stock' => 10, 'cost' => 1000, 'price' => 1500, 'tracked' => 'Stok', 'status' => 'Aktif'],
        'promo' => ['code' => 'SALE', 'minimum' => 1000, 'until' => now()->addDay()->toDateString(), 'bonus' => 'B1', 'barang' => 9, 'cost' => 1000, 'price' => 1500, 'amount' => 1],
        'akses' => ['name' => 'Operator'],
        'kasir' => ['name' => 'Kasir', 'username' => 'k1', 'role' => 'Operator', 'tenant' => 'Toko', 'password' => 'passw1234'],
    ] as $k => $row) {
        $this->postJson('/master/'.$k, $row)->assertOk();
    }
    $this->postJson('/master/nfc', ['member' => 6, 'code' => '002', 'pin' => '120901', 'pin_confirmation' => '120901', 'status' => 'Aktif'])->assertUnprocessable();
    $this->get('/master/nfc')->assertDontSee('120901');
    expect(json_decode(DB::table('records')->find(7)->data)->pin)->not->toBe('120901');

});

it('signs out a disabled session on the next request', function () {
    $this->get('/master/jenis')->assertOk();
    $this->admin->forceFill(['active' => false])->save();
    $this->get('/master/jenis')->assertRedirect('/login');
    $this->assertGuest();
});
it('checks the current balance before correcting a shelf', function () {
    $this->postJson('/master/jenis', ['name' => 'Teh'])->assertOk();
    $this->postJson('/master/barang', ['code' => '001', 'name' => 'Teh', 'jenis' => 1, 'stock' => 7, 'cost' => 100, 'price' => 150, 'status' => 'Aktif', 'tracked' => 'Stok', 'tenant' => 'Toko'])->assertOk();
    $payload = ['id' => 2, 'op' => 'correct', 'balance' => 1, 'previous' => 7, 'stock' => 6, 'reason' => 'Stok opname'];
    $this->postJson('/master/barang', $payload)->assertOk();
    $this->postJson('/master/barang', $payload)->assertUnprocessable();
    $this->assertDatabaseHas('balances', ['shelf' => 6]);
});

it('keeps leading zeros, protects the owner and posts each wallet entry once', function () {
    $this->postJson('/master/tipe', ['name' => 'Umum', 'discount' => 0, 'rate' => 0])->assertOk();
    $this->postJson('/master/member', ['name' => 'Ayu', 'tipe' => 1])->assertOk();
    $this->postJson('/master/member', ['name' => 'Adi', 'tipe' => 1])->assertOk();
    $card = ['member' => 2, 'code' => '000123', 'status' => 'Aktif', 'pin' => '001234', 'pin_confirmation' => '001234', 'balance' => 999];
    $this->postJson('/master/nfc', $card)->assertOk();
    $this->postJson('/master/nfc', array_replace($card, ['member' => 3]))->assertUnprocessable();
    $lookup = ['operation' => 'lookup', 'code' => '000123'];
    $this->postJson('/kartu', $lookup)->assertOk()->assertJsonPath('balance', 0)->assertJsonPath('name', 'Ayu')->assertDontSee('001234');
    $this->postJson('/kartu', ['operation' => 'lookup', 'code' => '123'])->assertUnprocessable();
    $deposit = ['code' => '000123', 'operation' => 'deposit', 'token' => (string) Str::uuid(), 'amount' => 50000, 'revision' => 1];
    $this->postJson('/kartu', $deposit)->assertOk()->assertJsonPath('balance', 50000);
    $this->postJson('/kartu', $deposit)->assertOk()->assertJsonPath('balance', 50000);
    $pay = ['operation' => 'payment', 'code' => '000123', 'pin' => '001234', 'amount' => 12500, 'token' => (string) Str::uuid(), 'revision' => 2, 'reference' => 'INV-001'];
    $this->postJson('/kartu', array_replace($pay, ['pin' => '111111']))->assertUnprocessable();
    $this->postJson('/kartu', array_replace($pay, ['amount' => 60000]))->assertUnprocessable();
    $this->postJson('/kartu', $pay)->assertOk()->assertJsonPath('balance', 37500)->assertJsonCount(2, 'entries');
    $this->postJson('/kartu', array_replace($pay, ['token' => (string) Str::uuid(), 'revision' => 3]))->assertUnprocessable();
    $this->postJson('/master/nfc', ['id' => 4, 'revision' => 3, 'member' => 3, 'code' => '000123', 'status' => 'Aktif'])->assertUnprocessable();
    $this->postJson('/master/nfc', ['id' => 4, 'revision' => 3, 'member' => 2, 'code' => '000123', 'status' => 'Nonaktif', 'balance' => 0])->assertOk();
    $this->postJson('/kartu', array_replace($deposit, ['token' => (string) Str::uuid(), 'revision' => 4]))->assertUnprocessable();
    $this->postJson('/kartu', $lookup)->assertJsonPath('balance', 37500);
    $this->assertDatabaseCount('card_entries', 2);
    $this->postJson('/master/nfc', ['op' => 'delete', 'id' => 4, 'revision' => 4])->assertUnprocessable();
    $u = User::factory()->create();
    $u->assignRole('Kasir Tenant');
    $this->actingAs($u->refresh());
    $this->postJson('/kartu', $deposit)->assertForbidden();
});

it('shows the password toggle and protects the dashboard by role and note owner', function () {
    $this->postJson('/master/catatan', ['name' => 'Catatan privat toko', 'date' => now()->format('Y-m-d\TH:i')])->assertOk();
    $this->get('/')->assertOk()->assertSee('Catatan privat toko')->assertSee('Kas Kasir Hari Ini')->assertSee('Total Asset Nilai');
    $this->actingAs(User::factory()->create()->assignRole('Kasir Tenant')->refresh());
    $this->get('/')->assertOk()->assertDontSee('Catatan privat toko')->assertDontSee('Kas Kasir Hari Ini')->assertDontSee('Total Asset Nilai')->assertDontSee('Total Rekening Bank');
    $this->post('/logout');
    $this->get('/login')->assertOk()->assertSee('fa-eye')->assertSee('Tampilkan password');
});
