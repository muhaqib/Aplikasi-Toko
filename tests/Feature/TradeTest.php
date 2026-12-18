<?php

use App\Models\User;
use App\TradeCatalog;
use App\TradeReports;
use App\TradeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed();
    $this->actingAs(User::first());
    $this->postJson('/master/jenis', ['name' => 'Minuman'])->assertOk();
    $this->postJson('/master/barang', ['name' => 'Teh', 'code' => '001', 'jenis' => 1, 'stock' => 4, 'cost' => 12000, 'price' => 20000, 'tracked' => 'Stok', 'tenant' => 'Toko', 'status' => 'Aktif'])->assertOk();
    $this->postJson('/transaksi/saldo', ['token' => Str::uuid()->toString(), 'amount' => 200000])->assertOk();
});
function tradeInput(array $values): array
{
    return ['token' => (string) Str::uuid()] + $values;
}
it('renders all authorized trade and report screens', function () {
    foreach (['transaksi' => TradeCatalog::SALES, 'laporan' => TradeCatalog::REPORTS] as $area => $items) {
        foreach ($items as $key => $name) {
            $this->get("/$area/$key")->assertOk()->assertSee($name);
        }
    }
});
it('posts once, restores partial returns and reconciles profit', function () {
    $sale = tradeInput(['items' => [['id' => 2, 'qty' => 3]], 'discount' => 6000, 'paid' => 60000, 'expected' => 54000, 'method' => 'Cash']);
    $id = $this->postJson('/transaksi/kasir', $sale)->assertOk()->json('id');
    $this->postJson('/transaksi/kasir', $sale)->assertOk()->assertJsonPath('id', $id);
    $this->assertDatabaseHas('balances', ['shelf' => 1]);
    $this->postJson('/transaksi/kasir', tradeInput(['items' => [['id' => 2, 'qty' => 2]], 'expected' => 40000, 'paid' => 40000]))->assertUnprocessable();
    $ret = $this->postJson('/transaksi/retur', tradeInput(['parent' => $id, 'line' => 1, 'qty' => 1, 'note' => 'Uji']))->assertOk()->json('id');
    $this->assertDatabaseHas('balances', ['returned' => 1, 'shelf' => 1]);
    $this->postJson('/transaksi/retur', tradeInput(['op' => 'restock', 'parent' => $ret]))->assertOk();
    $this->assertDatabaseHas('balances', ['returned' => 0, 'shelf' => 2]);
    $this->get('/laporan/penjualan')->assertOk()->assertSee('36.000')->assertSee('12.000');
    expect(TradeService::drawer(1))->toBe(236000);
});
it('can hold and pay by card with rollback and refund', function () {
    $this->postJson('/master/tipe', ['name' => 'Umum', 'rate' => 0, 'discount' => 0])->assertOk();
    $this->postJson('/master/member', ['name' => 'Ayu', 'tipe' => 3])->assertOk();
    $this->postJson('/master/nfc', ['member' => 4, 'code' => '0009', 'pin' => '012345', 'pin_confirmation' => '012345', 'status' => 'Aktif'])->assertOk();
    $this->postJson('/kartu', tradeInput(['code' => '0009', 'operation' => 'deposit', 'amount' => 50000, 'revision' => 1]))->assertOk();
    $this->postJson('/kartu-kasir', ['code' => '0009'])->assertOk()->assertJsonPath('balance', 50000)->assertJsonMissingPath('pin')->assertJsonMissingPath('entries');
    $data = ['member' => 4, 'items' => [['id' => 2, 'qty' => 1]], 'expected' => 20000, 'method' => 'RFID', 'code' => '0009'];
    $id = $this->postJson('/transaksi/kasir', tradeInput(['op' => 'hold'] + $data))->assertOk()->json('id');
    $data['parent'] = $id;
    $this->postJson('/transaksi/kasir', tradeInput(['pin' => '123456'] + $data))->assertUnprocessable();
    $this->assertDatabaseHas('balances', ['shelf' => 4]);
    $nota = $this->postJson('/transaksi/kasir', tradeInput(['pin' => '012345'] + $data))->assertOk()->json('id');
    $this->postJson('/transaksi/kasir', tradeInput(['pin' => '012345'] + $data))->assertUnprocessable();
    $this->assertDatabaseHas('card_entries', ['operation' => 'payment', 'closing' => 30000]);
    $this->postJson('/transaksi/retur', tradeInput(['parent' => $nota, 'line' => DB::table('trade_lines')->where('doc', $nota)->value('id'), 'qty' => 1, 'note' => 'Uji retur']))->assertOk();
    $this->assertDatabaseHas('card_entries', ['operation' => 'refund', 'closing' => 50000]);
});
it('receives a PO in two lots and rejects repeats', function () {
    $this->postJson('/master/supplier', ['name' => 'Supplier A'])->assertOk();
    $po = $this->postJson('/transaksi/po', tradeInput(['items' => [['id' => 2, 'qty' => 20]]]))->assertOk()->json('id');
    $this->postJson('/transaksi/po', tradeInput(['op' => 'approve', 'parent' => $po]))->assertOk();
    foreach ([12, 8] as $qty) {
        $row = tradeInput(['parent' => $po, 'supplier' => 3, 'reference' => 'S'.$qty, 'account' => 'Brankas', 'due' => today()->toDateString(), 'items' => [['id' => 2, 'qty' => $qty]]]);
        $this->postJson('/transaksi/pembelian', $row)->assertOk();
        $this->postJson('/transaksi/pembelian', $row)->assertOk();
    }
    expect((float) DB::table('balances')->sum('warehouse'))->toBe(20.0);
    $this->assertDatabaseHas('trade_docs', ['id' => $po, 'status' => 'Diterima']);
});
it('denies financial reports to cashiers and blocks duplicate opening', function () {
    $this->postJson('/transaksi/saldo', tradeInput(['amount' => 0]))->assertUnprocessable();
    $u = User::factory()->create();
    $u->assignRole('Kasir Tenant');
    $this->actingAs($u->refresh());
    $this->get('/laporan/laba')->assertForbidden();
    $this->get('/transaksi/kasir')->assertOk();
    $this->postJson('/transaksi/bank', tradeInput(['amount' => 1]))->assertForbidden();
});
it('keeps active cart separate and rejects stale checkout', function () {
    $items = [['id' => 2, 'qty' => 1]];
    $this->postJson('/keranjang', ['shift' => 1, 'revision' => 0, 'items' => $items])->assertOk()->assertJsonPath('revision', 1);
    $this->get('/transaksi/cart')->assertOk()->assertSee('Teh');
    $this->postJson('/keranjang', ['shift' => 1, 'revision' => 1, 'items' => [], 'remove' => 2, 'reason' => 'Salah produk'])->assertOk();
    $this->postJson('/transaksi/kasir', tradeInput(['items' => $items, 'expected' => 20000, 'paid' => 20000, 'cartRevision' => 1]))->assertUnprocessable();
    $this->assertDatabaseHas('balances', ['shelf' => 4]);
});
it('posts cash, donation, safe and closing balance once', function () {
    $this->postJson('/transaksi/kasir', tradeInput(['items' => [['id' => 2, 'qty' => 1]], 'paid' => 25000, 'expected' => 20000, 'donation' => 500]))->assertOk();
    $this->postJson('/transaksi/brankas', tradeInput(['direction' => 'Setoran', 'amount' => 50000, 'note' => 'Setor']))->assertOk();
    expect(TradeService::drawer(1))->toBe(170500);
    $this->get('/laporan/jurnal')->assertOk()->assertSee('170.500');
    $this->postJson('/transaksi/saldo', tradeInput(['op' => 'close', 'amount' => 170500]))->assertOk();
    $this->postJson('/transaksi/kasir', tradeInput(['items' => [['id' => 2, 'qty' => 1]], 'paid' => 20000, 'expected' => 20000]))->assertUnprocessable();
});
it('settles receivables without inflating sales and rejects an overpayment', function () {
    $this->postJson('/master/tipe', ['name' => 'Umum', 'discount' => 0, 'rate' => 0])->assertOk();
    $this->postJson('/master/member', ['name' => 'Dita', 'tipe' => 3])->assertOk();
    $id = $this->postJson('/transaksi/kasir', tradeInput(['items' => [['id' => 2, 'qty' => 2]], 'member' => 4, 'paid' => 10000, 'expected' => 40000, 'method' => 'Tempo', 'due' => today()->toDateString()]))->assertOk()->json('id');
    $this->postJson('/transaksi/piutang', tradeInput(['op' => 'pay', 'parent' => $id, 'amount' => 20000, 'account' => 'Bank']))->assertOk();
    $this->postJson('/transaksi/piutang', tradeInput(['op' => 'pay', 'parent' => $id, 'amount' => 20000, 'account' => 'Bank']))->assertUnprocessable();
    $this->assertDatabaseHas('trade_docs', ['id' => $id, 'remaining' => 10000, 'amount' => 40000]);
    $this->get('/laporan/dana')->assertOk()->assertSee('20.000');
    $this->get('/laporan/laba')->assertOk()->assertSee('40.000');
});
it('applies independent count approval once and checks changing balances', function () {
    $input = ['items' => [['id' => 2, 'balance' => 1, 'expected' => 4, 'qty' => 2]], 'target' => 'shelf'];
    $id = $this->postJson('/transaksi/opname', tradeInput($input))->assertOk()->json('id');
    $approval = ['op' => 'approve', 'parent' => $id];
    $this->postJson('/transaksi/opname', tradeInput($approval))->assertUnprocessable();
    $manager = User::factory()->create();
    $manager->assignRole('Full Administrator');
    $this->actingAs($manager->refresh());
    $this->postJson('/transaksi/opname', tradeInput($approval))->assertOk();
    $this->postJson('/transaksi/opname', tradeInput($approval))->assertUnprocessable();
    $this->assertDatabaseHas('balances', ['shelf' => 2]);
});

it('keeps separate counts for two lots of the same product after a transfer and return', function () {
    $order = ['items' => [['id' => 2, 'qty' => 5]]];
    $request = $this->postJson('/transaksi/request', tradeInput($order))->assertOk()->json('id');
    $this->postJson('/transaksi/request', tradeInput(['op' => 'approve', 'parent' => $request]))->assertOk();
    $transfer = $this->postJson('/transaksi/transfer', tradeInput($order + ['reference' => 'TF-01', 'parent' => $request]))->assertOk()->json('id');
    $line = DB::table('trade_lines')->where('doc', $transfer)->value('id');
    $this->postJson('/transaksi/retur-beli', tradeInput(['parent' => $transfer, 'line' => $line, 'qty' => 1, 'note' => 'Rusak']))->assertOk();
    $counts = [['id' => 2, 'balance' => 1, 'expected' => 0, 'qty' => 1], ['id' => 2, 'balance' => 2, 'expected' => 4, 'qty' => 3]];
    $this->postJson('/transaksi/opname', tradeInput(['target' => 'warehouse', 'items' => [$counts[0], $counts[0]]]))->assertUnprocessable();
    $id = $this->postJson('/transaksi/opname', tradeInput(['target' => 'warehouse', 'items' => $counts]))->assertOk()->json('id');
    $this->actingAs(User::factory()->create()->assignRole('Full Administrator')->refresh());
    $this->postJson('/transaksi/opname', tradeInput(['op' => 'approve', 'parent' => $id]))->assertOk();
    $this->assertDatabaseHas('balances', ['id' => 1, 'warehouse' => 1]);
    $this->assertDatabaseHas('balances', ['id' => 2, 'warehouse' => 3]);
});
it('reconciles bank payments shipping bills and sales reporting', function () {
    $this->postJson('/master/transfer', ['name' => 'Bank Uji'])->assertOk();
    $this->postJson('/master/tagihan', ['name' => 'Listrik'])->assertOk();
    $sale = ['items' => [['id' => 2, 'qty' => 1]], 'expected' => 20000, 'method' => 'Transfer', 'reference' => 'A001', 'category' => '3'];
    $parent = $this->postJson('/transaksi/kasir', tradeInput($sale))->assertOk()->json('id');
    $this->postJson('/transaksi/kasir', tradeInput($sale))->assertUnprocessable();
    $this->postJson('/transaksi/ongkir', tradeInput(compact('parent') + ['amount' => 5000, 'name' => 'Dina', 'phone' => '08123', 'address' => 'Solo', 'account' => 'Bank']))->assertOk();
    $bill = $this->postJson('/transaksi/tagihan', tradeInput(['category' => '4', 'reference' => 'B001', 'amount' => 15000]))->assertOk()->json('id');
    $this->postJson('/transaksi/tagihan', tradeInput(['parent' => $bill, 'op' => 'pay', 'amount' => 10000, 'account' => 'Bank']))->assertOk();
    $this->postJson('/transaksi/bank', tradeInput(['amount' => 2000, 'direction' => 'Keluar', 'note' => 'Administrasi']))->assertOk();
    $this->postJson('/transaksi/lain', tradeInput(['amount' => 3000, 'direction' => 'Masuk', 'note' => 'Lainnya']))->assertOk();
    $totals = (new TradeReports)->make('neraca', [])['totals'];
    expect($totals['Mutasi bank'])->toEqual(13000)->and($totals['Utang lain'])->toEqual(5000);
    foreach (TradeCatalog::REPORTS as $key => $title) {
        $this->get('/laporan/'.$key)->assertOk();
    }
});
it('validates visitor counts and cancels a promotion draft', function () {
    $data = ['date' => today()->toDateString(), 'ordinary' => 3, 'voucher' => 2, 'visitors' => 5];
    $this->postJson('/transaksi/kinerja', tradeInput(['visitors' => 4] + $data))->assertUnprocessable();
    $this->postJson('/transaksi/kinerja', tradeInput($data))->assertOk();
    $this->postJson('/transaksi/kinerja', tradeInput($data))->assertUnprocessable();
    $parent = $this->postJson('/transaksi/dpc', tradeInput(['name' => 'Promo Jumat', 'note' => 'Setiap Jumat']))->assertOk()->json('id');
    $this->postJson('/transaksi/dpc', tradeInput(compact('parent') + ['op' => 'cancel', 'note' => 'Tidak jadi']))->assertOk();
    $this->assertDatabaseHas('trade_docs', ['id' => $parent, 'status' => 'Batal']);
});

it('summarizes live stock, sales, receivables and safe deposits on the dashboard', function () {
    $this->postJson('/transaksi/kasir', tradeInput(['items' => [['id' => 2, 'qty' => 2]], 'expected' => 40000, 'paid' => 40000, 'method' => 'Cash']))->assertOk();
    $this->postJson('/transaksi/brankas', tradeInput(['direction' => 'Setoran', 'amount' => 17000, 'note' => 'Simpan']))->assertOk();
    $this->postJson('/transaksi/piutang', tradeInput(['name' => 'Tamu', 'reference' => 'P01', 'amount' => 15500]))->assertOk();
    $this->get('/')->assertOk()->assertSee('Rp. 24.000')->assertSee('Rp. 17.000')->assertSee('Rp. 15.500')->assertSee('[001] Teh')->assertSee('Sisa 2')->assertSeeInOrder(['<b>2</b>', 'Produk Terjual Hari Ini'], false);
});
