<?php

use App\Models\User;
use App\TradeReports;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed();
    $this->admin = User::first();
    $this->admin->update(['password' => 'local-password']);
    $this->actingAs($this->admin);
});
it('persists escaped receipt headers for sales and reprints', function () {
    $this->postJson('/pengaturan/struk', ['name' => 'Toko Sore', 'paper' => '58', 'footer' => '<b>Salam</b>'])->assertOk();
    foreach (['/transaksi/kasir', '/laporan/struk'] as $url) {
        $this->get($url)->assertOk()->assertSee('Toko Sore')->assertSee('&lt;b&gt;Salam', false)->assertDontSee('<b>Salam</b>', false);
    }
    $this->get('/histori/log?month='.now()->format('Y-m'))->assertOk()->assertSee('Ubah struk');
    $this->get('/histori/log?month='.now()->subMonthNoOverflow()->format('Y-m'))->assertOk()->assertDontSee('Ubah struk');
});
it('uploads, preserves and removes a receipt logo', function (): void {
    $url = '/pengaturan/struk';
    $fields = ['name' => 'Toko', 'paper' => '58'];
    $logo = UploadedFile::fake()->image('logo.png', 80, 80);
    $source = 'data:image/png;base64,'.base64_encode($logo->get());
    $this->get($url)->assertOk()->assertSee('Logo Struk');
    $this->post($url, $fields + ['logo' => $logo])->assertOk();
    $this->postJson($url, $fields)->assertOk();
    $this->postJson($url, $fields + ['logo' => UploadedFile::fake()->image('large.jpg')->size(257)])->assertInvalid('logo');
    foreach (['/transaksi/kasir', '/laporan/struk'] as $page) {
        $this->get($page)->assertOk()->assertSee($source, false);
    }
    $this->postJson($url, $fields + ['remove_logo' => 1])->assertOk();
    $this->get('/transaksi/kasir')->assertOk()->assertDontSee($source, false);
});
it('limits backup and verifies credentials for a password change', function () {
    $this->postJson('/pengaturan/backup', ['current_password' => 'bad'])->assertUnprocessable();
    $payload = ['password' => 'new-long-password', 'password_confirmation' => 'new-long-password'];
    $this->postJson('/akun/password', $payload + ['current_password' => 'bad'])->assertUnprocessable();
    $this->postJson('/akun/password', $payload + ['current_password' => 'local-password'])->assertOk();
    expect(Hash::check('new-long-password', $this->admin->fresh()->password))->toBeTrue();
    $this->get('/pengaturan/backup')->assertOk()->assertSee('Ya, Keluar!');
    $this->post('/logout')->assertRedirect();
    $this->assertGuest();
    $this->assertDatabaseHas('events_pos', ['action' => 'Logout']);
    $this->post('/login', ['username' => $this->admin->username, 'password' => 'new-long-password'])->assertRedirect();
    $this->assertDatabaseHas('events_pos', ['action' => 'Login']);
    $this->post('/logout');
    $this->actingAs(User::factory()->create()->assignRole('Kasir Tenant')->refresh());
    $this->postJson('/pengaturan/backup')->assertForbidden();
    $this->get('/histori/log')->assertForbidden();
});
it('caps total depreciation and reverses noncash expense on correction', function () {
    $post = fn ($kind, $values) => $this->postJson('/aktiva/'.$kind, ['token' => (string) Str::uuid()] + $values + ['op' => 'save']);
    $category = $post('jenis', ['name' => 'Komputer', 'amount' => 500000])->assertOk()->json('id');
    $input = compact('category') + ['note' => 'Bulanan', 'amount' => 300000];
    $id = $post('nilai', $input)->assertOk()->json('id');
    $post('nilai', $input)->assertUnprocessable();
    $post('jenis', ['id' => $category, 'revision' => 1, 'amount' => 200000, 'name' => 'Komputer'])->assertUnprocessable();
    $post('nilai', ['id' => $id, 'revision' => 1, 'amount' => 100000] + $input)->assertOk();
    expect((new TradeReports)->make('laba', [])['totals']['Beban penyusutan'])->toEqual(100000);
    $post('nilai', ['id' => $id, 'revision' => 2, 'op' => 'delete'])->assertOk();
    expect((new TradeReports)->make('laba', [])['totals']['Beban penyusutan'])->toEqual(0);
    expect(DB::table('cash_flows')->count())->toBe(0);
});
