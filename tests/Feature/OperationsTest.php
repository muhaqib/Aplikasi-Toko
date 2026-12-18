<?php

use App\Models\User;
use App\SalesChart;
use App\TradeCatalog;
use App\TradeReports;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed();
    $this->actingAs(User::first());
});
function opsPayload(array $v): array
{
    return ['token' => (string) Str::uuid()] + $v + ['op' => 'save'];
}
it('renders authorized pages and protects staff records', function () {
    foreach (TradeCatalog::OPERATIONS as $area => $links) {
        foreach ($links as $key => $name) {
            $this->get("/$area/$key")->assertOk();
        }
    }
    $this->actingAs(User::factory()->create()->assignRole('Kasir Tenant')->refresh());
    $this->get('/karyawan/gaji')->assertForbidden();
    $this->postJson('/biaya/data', [])->assertForbidden();
});
it('reconciles payroll with attendance, loan payments and reversals', function () {
    $day = today()->toDateString();
    $job = $this->postJson('/karyawan/jabatan', opsPayload(['name' => 'Sales', 'allowance' => 100000]))->assertOk()->json('id');
    $employee = $this->postJson('/karyawan/data', opsPayload(['name' => 'Ayu', 'category' => $job, 'gender' => 'Perempuan', 'base' => 2000000, 'transport' => 15000, 'meal' => 10000]))->assertOk()->json('id');
    $this->postJson('/karyawan/data', opsPayload(['op' => 'schedule', 'id' => $employee, 'revision' => 1, 'schedule' => [['day' => 1, 'start' => '08:00', 'end' => '16:30']]]))->assertOk();
    $attendance = compact('employee', 'day') + ['start' => '08:00', 'end' => '16:30'];
    $att = $this->postJson('/karyawan/absensi', opsPayload($attendance))->assertOk()->json('id');
    $this->postJson('/karyawan/absensi', opsPayload($attendance))->assertUnprocessable();
    $this->postJson('/karyawan/akun', opsPayload(['name' => 'Iuran', 'type' => 'Potongan', 'amount' => 5000]))->assertOk();
    $id = $this->postJson('/karyawan/kasbon', opsPayload(compact('employee', 'day') + ['amount' => 200000, 'fund' => 'Brankas']))->assertOk()->json('id');
    $this->postJson('/karyawan/kasbon', opsPayload(compact('id') + ['op' => 'pay', 'revision' => 1, 'payment' => 50000, 'fund' => 'Bank']))->assertOk();
    $slip = compact('employee') + ['month' => substr($day, 0, 7), 'expected' => 2020000, 'deduct' => 100000, 'fund' => 'Bank'];
    $salary = $this->postJson('/karyawan/gaji', opsPayload($slip))->assertOk()->json('id');
    $this->postJson('/karyawan/gaji', opsPayload($slip))->assertUnprocessable();
    $this->postJson('/karyawan/absensi', opsPayload(['op' => 'delete', 'id' => $att, 'revision' => 1]))->assertUnprocessable();
    $this->get('/karyawan/kasbon')->assertOk();
    $this->assertDatabaseHas('staff_entries', ['id' => $id, 'remaining' => 50000]);
    expect((new TradeReports)->make('laba', [])['totals']['Biaya gaji'])->toEqual(2120000);
    expect((new TradeReports)->make('neraca', [])['totals']['Piutang kasbon'])->toEqual(50000);
    $this->postJson('/karyawan/gaji', opsPayload(['op' => 'delete', 'id' => $salary, 'revision' => 1]))->assertOk();
    $this->assertDatabaseHas('staff_entries', ['id' => $id, 'remaining' => 150000]);
    expect((new TradeReports)->make('neraca', [])['totals']['Piutang kasbon'])->toEqual(150000);
});
it('reverses expense corrections once', function () {
    $category = $this->postJson('/biaya/jenis', opsPayload(['name' => 'Listrik']))->assertOk()->json('id');
    $input = opsPayload(compact('category') + ['note' => 'Desember', 'amount' => 40000, 'method' => 'Cash', 'fund' => 'Brankas']);
    $id = $this->postJson('/biaya/data', $input)->assertOk()->json('id');
    $this->postJson('/biaya/data', $input)->assertOk()->assertJsonPath('id', $id);
    $this->postJson('/biaya/data', opsPayload(compact('id', 'category') + ['revision' => 1, 'note' => 'Desember', 'amount' => 60000, 'method' => 'Transfer', 'fund' => 'Bank']))->assertOk();
    expect((new TradeReports)->make('laba', [])['totals']['Biaya operasional'])->toEqual(60000);
    $this->postJson('/biaya/data', opsPayload(compact('id') + ['revision' => 2, 'op' => 'delete']))->assertOk();
    expect((new TradeReports)->make('laba', [])['totals']['Biaya operasional'])->toEqual(0);
});
it('charts net sales after discounts and returns', function () {
    $this->postJson('/master/jenis', ['name' => 'Minuman'])->assertOk();
    $this->postJson('/master/barang', ['name' => 'Teh', 'code' => '001', 'jenis' => 1, 'stock' => 4, 'cost' => 12000, 'price' => 20000, 'tracked' => 'Stok', 'tenant' => 'Toko', 'status' => 'Aktif'])->assertOk();
    $this->postJson('/transaksi/saldo', ['token' => Str::uuid()->toString(), 'amount' => 200000])->assertOk();
    $sale = opsPayload(['items' => [['id' => 2, 'qty' => 3]], 'discount' => 6000, 'paid' => 60000, 'expected' => 54000, 'method' => 'Cash']);
    $id = $this->postJson('/transaksi/kasir', $sale)->assertOk()->json('id');
    $this->postJson('/transaksi/kasir', $sale)->assertOk()->assertJsonPath('id', $id);
    $this->assertDatabaseHas('balances', ['shelf' => 1]);
    $this->postJson('/transaksi/kasir', opsPayload(['items' => [['id' => 2, 'qty' => 2]], 'expected' => 40000, 'paid' => 40000]))->assertUnprocessable();
    $ret = $this->postJson('/transaksi/retur', opsPayload(['parent' => $id, 'line' => 1, 'qty' => 1, 'note' => 'Uji']))->assertOk()->json('id');
    $this->assertDatabaseHas('balances', ['returned' => 1, 'shelf' => 1]);
    foreach (['barang', 'bulan', 'tahun'] as $key) {
        $r = (new SalesChart)->series($key, null, null);
        expect($r[0]['qty'])->toEqual(2)->and($r[0]['sales'])->toEqual(36000);
        expect((new SalesChart)->series($key,null,today()->subDay()->toDateString()))->toBeEmpty();
    }
});
