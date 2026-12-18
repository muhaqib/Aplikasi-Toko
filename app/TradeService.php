<?php

namespace App;

use App\Inventory as I;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TradeService
{
    private array $v;

    private int $id;

    private string $number;

    private ?int $shift = null;

    private function data(string $kind, int $id): array
    {
        $r = DB::table('records')->where('kind', $kind)->lockForUpdate()->find($id);
        I::check((bool) $r, "Data $kind tidak ditemukan.");

        return json_decode($r->data, true);
    }

    private function parent(array $kinds): object
    {
        $r = DB::table('trade_docs')->whereIn('kind', $kinds)->lockForUpdate()->find($this->v['parent'] ?? 0);
        I::check((bool) $r, 'Dokumen asal tidak ditemukan.');
        if (auth()->user()->hasRole('Kasir Tenant')) {
            abort_unless($r->actor === auth()->id(), 403);
        }

        return $r;
    }

    private function update(array $values): void
    {
        DB::table('trade_docs')->where('id', $this->id)->update($values + ['updated_at' => now()]);
    }

    private function flow(string $account, int $amount, string $label): void
    {
        if (! $amount) {
            return;
        }
        if ($account === 'Kasir') {
            I::check((bool) $this->shift, 'Buka Saldo Awal dahulu.');
        }
        DB::table('cash_flows')->insert(['doc' => $this->id, 'amount' => $amount, 'account' => $account, 'label' => $label, 'created_at' => now()]);
    }

    public static function drawer(int $shift): int
    {
        return (int) DB::table('cash_flows')->join('trade_docs', 'doc', '=', 'trade_docs.id')->where('shift', $shift)->where('account', 'Kasir')->sum('cash_flows.amount');
    }

    public function run(string $kind, array $input): int
    {
        $money = 'nullable|integer|min:0|max:999999999999';
        $text = 'nullable|string|max:120';
        $v = validator($input, [
            'cartRevision' => 'nullable|integer', 'token' => 'required|uuid', 'items' => 'nullable|array|max:2000', 'items.*.id' => $kind === 'opname' ? 'required|integer' : 'required|integer|distinct', 'items.*.qty' => 'required|numeric|decimal:0,3|between:0,9999999', 'items.*.price' => $money, 'items.*.sell' => $money, 'items.*.cut' => $money, 'items.*.tax' => 'nullable|numeric|between:0,100', 'items.*.balance' => $kind === 'opname' ? 'required|integer|distinct' : 'nullable|integer', 'items.*.expected' => 'nullable|numeric',
            'parent' => 'nullable|integer', 'line' => 'nullable|integer', 'member' => 'nullable|integer', 'supplier' => 'nullable|integer', 'qty' => 'nullable|numeric|decimal:0,3|gt:0|max:9999999', 'amount' => $money, 'paid' => $money, 'donation' => $money, 'discount' => $money, 'expected' => $money, 'note' => 'nullable|string|max:600', 'method' => 'nullable|in:Cash,Transfer,Tempo,RFID', 'account' => 'nullable|in:Kasir,Bank,Brankas', 'direction' => 'nullable|in:Masuk,Keluar,Setoran', 'reference' => $text, 'name' => $text, 'category' => $text, 'date' => 'nullable|date_format:Y-m-d', 'due' => 'nullable|date_format:Y-m-d', 'target' => 'nullable|in:shelf,warehouse', 'code' => $text, 'pin' => 'nullable|string|max:6', 'phone' => $text, 'address' => 'nullable|string|max:500', 'ordinary' => $money, 'voucher' => $money, 'visitors' => $money, 'promo' => $text, 'taxDisplay' => 'nullable|boolean',
        ])->validate();
        $v['items'] = array_map(fn ($r) => array_intersect_key($r, array_flip(['id', 'qty', 'price', 'sell', 'cut', 'tax', 'balance', 'expected'])), $v['items'] ?? []);
        $this->v = $v;
        try {
            return DB::transaction(function () use ($kind, $v) {
                $u = auth()->user();
                DB::table('users')->orderBy('id')->lockForUpdate()->first();
                $fingerprint = hash('sha256', json_encode([$u->id, $kind, collect($v)->except('pin')->sortKeys()]));
                $old = DB::table('trade_docs')->where('token', $v['token'])->first();
                if ($old) {
                    I::check($old->fingerprint === $fingerprint, 'Token transaksi sudah dipakai.');

                    return $old->id;
                }
                $this->shift = DB::table('trade_docs')->where(['kind' => 'saldo', 'actor' => $u->id, 'status' => 'Buka'])->value('id');
                $this->number = strtoupper(substr($kind, 0, 4)).'-'.now()->format('ymdHis').'-'.strtoupper(Str::random(6));
                $details = collect($v)->only(['date', 'name', 'note', 'due', 'reference', 'member', 'category', 'phone', 'address', 'promo', 'supplier', 'method', 'paid', 'donation', 'taxDisplay', 'discount'])->all();
                if ($kind === 'kinerja') {
                    $details += collect($v)->only(['ordinary', 'voucher', 'visitors'])->all();
                }
                if (in_array($kind, ['brankas', 'bank', 'lain'])) {
                    $details['direction'] = $v['direction'] ?? 'Masuk';
                }
                $this->id = DB::table('trade_docs')->insertGetId(['token' => $v['token'], 'fingerprint' => $fingerprint, 'number' => $this->number, 'kind' => $kind, 'actor' => $u->id, 'operator' => $u->name, 'tenant' => $u->tenant, 'shift' => $this->shift, 'status' => 'Selesai', 'details' => json_encode($details), 'created_at' => now(), 'updated_at' => now()]);
                if ($this->shift && in_array($kind, ['kasir', 'hold', 'tutup'])) {
                    $cart = DB::table('register_carts')->where('shift', $this->shift)->lockForUpdate()->first();
                    if ($cart) {
                        if ($kind === 'tutup') {
                            I::check(! json_decode($cart->items, true), 'Masih ada keranjang aktif. Simpan dulu atau kosongkan.');
                        } else {
                            I::check(($v['cartRevision'] ?? 0) == $cart->revision, 'Keranjang berubah. Muat ulang halaman.');
                            DB::table('register_carts')->where('id', $cart->id)->update(['items' => '[]', 'revision' => $cart->revision + 1]);
                        }
                    }
                }
                $amount = (int) ($v['amount'] ?? 0);
                $note = $v['note'] ?? '';
                $account = $v['account'] ?? 'Kasir';
                $direction = $v['direction'] ?? 'Masuk';
                switch ($kind) {
                    case 'saldo':
                        I::check(! $this->shift, 'Kasir masih memiliki sesi aktif.');
                        $this->shift = $this->id;
                        $this->update(['status' => 'Buka', 'shift' => $this->id, 'amount' => $amount]);
                        $this->flow('Kasir', $amount, 'Saldo awal');
                        break;
                    case 'tutup':
                        I::check((bool) $this->shift, 'Tidak ada sesi aktif.');
                        $expected = self::drawer($this->shift);
                        I::check($amount === $expected || filled($note), 'Tuliskan alasan selisih kas.');
                        DB::table('trade_docs')->where('id', $this->shift)->update(['status' => 'Tutup', 'updated_at' => now()]);
                        $this->update(['amount' => $amount, 'parent' => $this->shift, 'details' => json_encode(['note' => $note, 'expected' => $expected, 'difference' => $amount - $expected])]);
                        break;
                    case 'kasir':case 'hold':$this->sale($details, $kind === 'hold');
                        break;
                    case 'batal':
                        $p = $this->parent(['hold', 'po', 'request', 'opname', 'dpc']);
                        I::check(in_array($p->status, ['Hold', 'Draf', 'Diajukan']) && filled($note), 'Dokumen sudah diproses atau alasan kosong.');
                        DB::table('trade_docs')->where('id', $p->id)->update(['status' => 'Batal', 'updated_at' => now()]);
                        $this->update(['parent' => $p->id]);
                        break;
                    case 'retur':case 'retur-beli':$this->returns($kind === 'retur');
                        break;
                    case 'masuk':
                        $p = $this->parent(['retur']);
                        I::check($p->status === 'Inspeksi', 'Retur sudah diproses.');
                        $line = DB::table('trade_lines')->where('doc', $p->id)->first();
                        foreach (json_decode($line->snapshot, true)['lots'] as $lot) {
                            $q = DB::table('balances')->where('id', $lot['id']);
                            I::check($q->value('returned') >= $lot['qty'], 'Stok retur kurang.');
                            $q->incrementEach(['returned' => -$lot['qty'], 'shelf' => $lot['qty']]);
                        }
                        DB::table('trade_docs')->where('id', $p->id)->update(['status' => 'Masuk rak']);
                        $this->update(['parent' => $p->id]);
                        break;
                    case 'po':case 'request':case 'pembelian':case 'transfer':case 'opname':$this->order($kind);
                        break;
                    case 'setujui':
                        $p = $this->parent(['opname', 'request', 'po']);
                        I::check(in_array($p->status, ['Draf', 'Diajukan']), 'Dokumen sudah diproses.');
                        if ($p->kind === 'opname') {
                            I::check($p->actor !== $u->id, 'Persetujuan memerlukan petugas berbeda.');
                            foreach (DB::table('trade_lines')->where('doc', $p->id)->get() as $line) {
                                $s = json_decode($line->snapshot, true);
                                $q = DB::table('balances')->where('id', $s['balance']);
                                I::check($q->lockForUpdate()->value($s['target']) == $s['expected'], 'Saldo berubah. Hitung ulang.');
                                $q->update([$s['target'] => $line->qty]);
                                I::event('opname', $line->product, $s + ['after' => $line->qty]);
                            }
                        }
                        DB::table('trade_docs')->where('id', $p->id)->update(['status' => $p->kind === 'opname' ? 'Selesai' : 'Disetujui', 'updated_at' => now()]);
                        $this->update(['parent' => $p->id]);
                        break;
                    case 'supplier':case 'piutang':case 'tagihan':
                        I::check($amount > 0 && filled($v['reference'] ?? null), 'Isi nomor nota dan nominal positif.');
                        if ($kind === 'supplier') {
                            $details['name'] = $this->data('supplier', $v['supplier'] ?? 0)['name'];
                        }
                        if ($kind === 'tagihan') {
                            $details['name'] = $this->data('tagihan', (int) ($v['category'] ?? 0))['name'];
                        }
                        I::check(filled($details['name'] ?? null), 'Nama pihak wajib diisi.');
                        I::check(empty($v['due']) || $v['due'] >= ($v['date'] ?? today()->toDateString()), 'Jatuh tempo tidak valid.');
                        $this->update(['external' => $kind.':'.$v['reference'], 'amount' => $amount, 'remaining' => $amount, 'status' => 'Terbuka', 'details' => json_encode($details)]);
                        break;
                    case 'angsuran':
                        $p = $this->parent(['kasir', 'pembelian', 'supplier', 'piutang', 'tagihan']);
                        $income = in_array($p->kind, ['kasir', 'piutang']);
                        $module = match ($p->kind) {
                            'kasir' => 'piutang','pembelian' => 'supplier',default => $p->kind
                        };
                        abort_unless(TradeCatalog::can('transaksi', $module, 'buat'), 403);
                        I::check($amount > 0 && $amount <= $p->remaining, 'Nominal harus positif dan tidak melebihi sisa.');
                        DB::table('trade_docs')->where('id', $p->id)->update(['remaining' => $p->remaining - $amount, 'status' => $amount === $p->remaining ? 'Lunas' : 'Sebagian', 'updated_at' => now()]);
                        $this->update(['amount' => $amount, 'parent' => $p->id, 'method' => $account === 'Bank' ? 'Transfer' : 'Cash']);
                        $this->flow($account, $income ? $amount : -$amount, 'Pelunasan '.$p->number);
                        break;
                    case 'lain':case 'bank':case 'brankas':
                        I::check($amount > 0 && filled($note), 'Isi nominal dan keterangan.');
                        $account = match ($kind) {
                            'lain' => 'Kasir','bank' => 'Bank',default => 'Brankas'
                        };
                        I::check($direction !== 'Setoran' || $kind === 'brankas', 'Tujuan setoran harus brankas.');
                        if ($direction === 'Setoran') {
                            I::check($this->shift && self::drawer($this->shift) >= $amount, 'Kas laci kurang.');
                            $this->flow('Kasir', -$amount, 'Setoran brankas');
                        } else {
                            $this->flow($account, $direction === 'Masuk' ? $amount : -$amount, $note);
                        }
                        $this->update(['amount' => $amount]);
                        break;
                    case 'ongkir':
                        $p = $this->parent(['kasir']);
                        I::check(filled($v['address'] ?? null) && filled($v['name'] ?? null) && filled($v['phone'] ?? null), 'Lengkapi data penerima.');
                        $this->update(['external' => 'kirim:'.$p->id, 'amount' => $amount, 'parent' => $p->id, 'method' => $account === 'Bank' ? 'Transfer' : 'Cash']);
                        $this->flow($account, $amount, 'Ongkir '.$p->number);
                        break;
                    case 'kinerja':
                        I::check(isset($v['date'],$v['ordinary'],$v['voucher'],$v['visitors']) && $v['visitors'] >= $v['ordinary'] + $v['voucher'], 'Jumlah pembeli tidak boleh melebihi pengunjung.');
                        $this->update(['external' => 'kinerja:'.$u->tenant.':'.$v['date'], 'amount' => $v['visitors']]);
                        break;
                    case 'dpc':
                        I::check(filled($v['name'] ?? null) && filled($note), 'Isi nama dan ketentuan promo.');
                        $this->update(['status' => 'Draf']);
                        break;
                    default:abort(404);
                }
                I::event('transaksi '.$kind, $this->id, ['number' => $this->number]);

                return $this->id;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            I::check(false, 'Referensi sudah digunakan. Periksa dokumen sebelumnya.');
        }
    }

    private function line(int $product, float $qty, int $total, int $cost, array $snapshot, ?int $source = null): void
    {
        DB::table('trade_lines')->insert(['doc' => $this->id, 'product' => $product, 'qty' => $qty, 'total' => $total, 'cost' => $cost, 'snapshot' => json_encode($snapshot), 'source' => $source, 'created_at' => now()]);
    }

    private function product(int $id): array
    {
        $p = $this->data('barang', $id);
        I::check($p['status'] === 'Aktif', 'Barang nonaktif.');
        if (auth()->user()->hasRole('Kasir Tenant')) {
            abort_unless($p['tenant'] === auth()->user()->tenant, 403);
        }

        return collect($p)->only(['code', 'name', 'tenant', 'jenis', 'sub', 'supplier', 'price', 'cost', 'discount', 'tax', 'tracked', 'box'])->all();
    }

    private function sale(array $details, bool $hold): void
    {
        $v = $this->v;
        I::check((bool) $this->shift, 'Buka Saldo Awal dahulu.');
        I::check(count($v['items']) > 0, 'Keranjang masih kosong.');
        if (! empty($v['parent'])) {
            $p = $this->parent(['hold']);
            I::check($p->status === 'Hold' && $p->actor === auth()->id(), 'Hold telah diambil atau milik kasir lain.');
            DB::table('trade_docs')->where('id', $p->id)->update(['status' => 'Diambil']);
            $this->update(['parent' => $p->id]);
        }
        $member = empty($v['member']) ? [] : $this->data('member', $v['member']);
        $details['name'] = $member['name'] ?? $v['name'] ?? 'Umum';
        $discount = (int) ($v['discount'] ?? 0);
        if ($discount > 0) {
            abort_unless(TradeCatalog::can('transaksi', 'kasir', 'setujui'), 403);
        }
        $net = 0;
        $lines = [];
        $gross = 0;
        foreach ($v['items'] as $item) {
            $p = $this->product($item['id']);
            $qty = (float) $item['qty'];
            I::check($qty > 0, 'Jumlah harus positif.');
            $base = (int) round($p['price'] * $qty);
            $cut = $member ? (int) round($base * max($p['discount'] ?? 0, $member['discount'] ?? 0) / 100) : 0;
            $net += $base - $cut;
            $gross += $base;
            $lines[] = [$item['id'], $p, $qty, $base - $cut, $cut];
        }
        I::check($net >= $discount, 'Diskon melebihi nilai belanja.');
        if (! empty($v['promo'])) {
            $promo = DB::table('records')->where(['kind' => 'promo', 'identity' => strtolower($v['promo'])])->lockForUpdate()->first();
            I::check((bool) $promo, 'Kode promo tidak ditemukan.');
            $pd = json_decode($promo->data, true);
            I::check($pd['until'] >= today()->toDateString() && $net - $discount >= $pd['minimum'], 'Promo kedaluwarsa atau minimum belanja belum tercapai.');
            $lines[] = [$pd['barang'], $this->product($pd['barang']), $pd['amount'], 0, 0, true];
            if (! $hold) {
                $pd['used']++;
                DB::table('records')->where('id', $promo->id)->update(['data' => json_encode($pd), 'revision' => $promo->revision + 1]);
            }
        }
        $tax = 0;
        $left = $net;
        $rest = $discount;
        foreach ($lines as $line) {
            [$id,$p,$qty,$base,$cut] = $line;
            $share = $left ? (int) round($rest * $base / $left) : 0;
            $rest -= $share;
            $left -= $base;
            $vat = (int) round(($base - $share) * ($p['tax'] ?? 0) / 100);
            $tax += $vat;
            $lots = [];
            $cost = 0;
            if (! $hold && $p['tracked'] === 'Stok') {
                $needed = $qty;
                foreach (DB::table('balances')->where('product', $id)->where('shelf', '>', 0)->orderBy('id')->lockForUpdate()->get() as $lot) {
                    $take = min($needed, (float) $lot->shelf);
                    DB::table('balances')->where('id', $lot->id)->decrement('shelf', $take);
                    $lots[] = ['id' => $lot->id, 'qty' => $take, 'cost' => $lot->cost];
                    $cost += $lot->cost * $take;
                    $needed = round($needed - $take, 3);
                    if (! $needed) {
                        break;
                    }
                }
                I::check(! $needed, 'Stok rak tidak cukup untuk '.$p['name']);
            } else {
                $cost = $qty * $p['cost'];
            }
            $floor = DB::table('records')->where('kind', 'lantai')->get()->first(fn ($r) => in_array($p['jenis'], json_decode($r->data, true)['groups'] ?? []));
            $p['floor'] = $floor ? json_decode($floor->data, true)['name'] : 'Belum dipetakan';
            $this->line($id, $qty, $base - $share + $vat, round($cost), $p + compact('lots', 'vat', 'share', 'cut') + ['bonus' => $line[5] ?? false]);
        }
        $total = $net - $discount + $tax;
        $details += compact('gross', 'net', 'tax');
        if ($hold) {
            $this->update(['status' => 'Hold', 'amount' => $total, 'details' => json_encode($details)]);

            return;
        }
        I::check(isset($v['expected']) && $v['expected'] == $total, 'Total berubah. Periksa harga dan potongan sebelum mengulangi.');
        $method = $v['method'] ?? 'Cash';
        $paid = (int) ($v['paid'] ?? 0);
        $donation = (int) ($v['donation'] ?? 0);
        $change = 0;
        $remaining = 0;
        I::check(! $donation || $method === 'Cash', 'Donasi hanya dari kembalian tunai.');
        switch ($method) {
            case 'Cash':
                $change = $paid - $total - $donation;
                I::check($change >= 0, 'Uang tunai kurang.');
                $this->flow('Kasir', $total + $donation, 'Penjualan tunai');
                break;
            case 'Transfer':
                I::check(filled($v['reference'] ?? null), 'Referensi transfer wajib diisi.');
                $details['channel'] = $this->data('transfer', (int) ($v['category'] ?? 0))['name'];
                $this->update(['external' => 'bank:'.$v['reference']]);
                $paid = $total;
                $this->flow('Bank', $total, 'Transfer '.$details['channel']);
                break;
            case 'Tempo':
                I::check($member && $paid < $total && ($v['due'] ?? '') >= today()->toDateString(), 'Pilih member, tanggal tempo dan uang muka di bawah total.');
                $remaining = $total - $paid;
                $this->flow('Kasir', $paid, 'Uang muka');
                break;
            case 'RFID':
                I::check($member && filled($v['code'] ?? null) && preg_match('/^[0-9]{6}$/D', $v['pin'] ?? '') && $total > 0, 'Pilih member serta masukkan ID kartu dan PIN 6 digit.');
                [$card] = CardLedger::apply(['operation' => 'payment', 'code' => $v['code'], 'token' => $v['token'], 'amount' => $total, 'reference' => $this->number, 'pin' => $v['pin']], $v['member']);
                $details['card'] = $card->id;
                $paid = $total;
                break;
        }
        $details['paid'] = $paid;
        $details['change'] = $change;
        $this->update(['amount' => $total, 'method' => $method, 'remaining' => $remaining, 'status' => $remaining ? 'Terbuka' : 'Lunas', 'details' => json_encode($details)]);
    }

    private function order(string $kind): void
    {
        $v = $this->v;
        I::check(count($v['items']) > 0, 'Pilih barang dahulu.');
        $receive = in_array($kind, ['pembelian', 'transfer']);
        $target = $v['target'] ?? 'warehouse';
        $details = collect($v)->only(['name', 'note', 'target', 'reference', 'supplier', 'date', 'due', 'discount', 'account'])->all();
        if ($kind === 'pembelian') {
            $details['supplierName'] = $this->data('supplier', $v['supplier'] ?? 0)['name'];
            I::check(filled($v['reference'] ?? null), 'Nomor nota supplier wajib diisi.');
            $this->update(['external' => 'supplier:'.$v['reference']]);
        }
        if ($kind === 'transfer') {
            I::check(filled($v['reference'] ?? null), 'Masukkan ID transfer.');
            $this->update(['external' => 'transfer:'.$v['reference']]);
            $target = 'warehouse';
        }
        if ($receive && ! empty($v['parent'])) {
            $parent = $this->parent([$kind === 'pembelian' ? 'po' : 'request']);
            I::check(in_array($parent->status, ['Disetujui', 'Sebagian']), 'Dokumen belum disetujui atau sudah selesai.');
            $this->update(['parent' => $parent->id]);
        }
        $total = 0;
        $remainingDiscount = $kind === 'pembelian' ? (int) ($v['discount'] ?? 0) : 0;
        $unallocated = 0;
        $catalog = [];
        foreach ($v['items'] as $row) {
            $product = $row['id'];
            $catalog[$product] = $this->product($product);
            $base = round(($row['price'] ?? $catalog[$product]['cost']) * $row['qty']) - ($row['cut'] ?? 0);
            I::check($base >= 0, 'Potongan terlalu besar.');
            $unallocated += round($base * (1 + ($row['tax'] ?? 0) / 100));
        }
        I::check($remainingDiscount <= $unallocated, 'Diskon melebihi nilai pesanan.');
        foreach ($v['items'] as $row) {
            $product = $row['id'];
            $p = $catalog[$product];
            $qty = (float) $row['qty'];
            I::check($p['tracked'] === 'Stok', 'Hanya barang dengan stok terlacak.');
            $source = null;
            if (isset($parent)) {
                $origin = DB::table('trade_lines')->where(['doc' => $parent->id, 'product' => $product])->lockForUpdate()->first();
                I::check($origin && $qty <= round($origin->qty - $origin->processed, 3), 'Jumlah melebihi sisa pesanan.');
                $source = $origin->id;
                DB::table('trade_lines')->where('id', $source)->increment('processed', $qty);
            }
            if ($kind === 'opname') {
                $b = DB::table('balances')->where('product', $product)->lockForUpdate()->find($row['balance'] ?? 0);
                I::check($b && isset($row['expected']) && $row['expected'] == $b->$target, 'Lot atau saldo berubah.');
                $this->line($product, $qty, 0, 0, $p + ['balance' => $b->id, 'expected' => $b->$target, 'target' => $target, 'lot' => $b->lot]);

                continue;
            }
            I::check($qty > 0, 'Jumlah harus positif.');
            $price = (int) ($row['price'] ?? $p['cost']);
            $base = round($price * $qty) - ($row['cut'] ?? 0);
            I::check($base >= 0, 'Potongan terlalu besar.');
            $subtotal = round($base * (1 + ($row['tax'] ?? 0) / 100));
            $share = $unallocated ? round($remainingDiscount * $subtotal / $unallocated) : 0;
            $unallocated -= $subtotal;
            $remainingDiscount -= $share;
            $subtotal -= $share;
            $total += $subtotal;
            $sell = $row['sell'] ?? $p['price'];
            $p['price'] = $price;
            if ($receive) {
                $lot = $this->number.'-'.$product;
                $cost = round($subtotal / $qty);
                $balance = DB::table('balances')->insertGetId(['product' => $product, 'lot' => $lot, $target => $qty, 'cost' => $cost, 'price' => $sell]);
                $p += compact('balance', 'lot', 'target');
                if ($target === 'warehouse') {
                    DB::table('records')->insert(['kind' => 'gudang', 'identity' => strtolower($lot), 'owner' => auth()->id(), 'created_at' => now(), 'updated_at' => now(), 'data' => json_encode(['code' => $lot, 'barang' => $product, 'cost' => $cost, 'price' => $sell, 'stock' => $qty])]);
                }
            }
            $this->line($product, $qty, $subtotal, $subtotal, $p + ['share' => $share, 'cut' => $row['cut'] ?? 0, 'taxRate' => $row['tax'] ?? 0], $source);
        }
        if (isset($parent)) {
            $open = DB::table('trade_lines')->where('doc', $parent->id)->whereColumn('qty', '>', 'processed')->exists();
            DB::table('trade_docs')->where('id', $parent->id)->update(['status' => $open ? 'Sebagian' : 'Diterima']);
        }
        $remaining = 0;
        $status = $receive ? 'Lunas' : ($kind === 'request' ? 'Diajukan' : 'Draf');
        if ($kind === 'pembelian') {

            $paid = (int) ($v['paid'] ?? 0);
            I::check($total >= 0 && $paid <= $total, 'Pembayaran atau diskon melebihi total.');
            $remaining = $total - $paid;
            if ($remaining) {
                I::check(($v['due'] ?? '') >= today()->toDateString(), 'Isi jatuh tempo untuk angsuran.');
                $status = 'Sebagian';
            }
            $details['paid'] = $paid;
            $this->flow($v['account'] ?? 'Kasir', -$paid, 'Pembelian');
        }
        $this->update(compact('status', 'remaining') + ['amount' => $total, 'details' => json_encode($details)]);
    }

    private function returns(bool $sale): void
    {
        $v = $this->v;
        $p = $this->parent($sale ? ['kasir'] : ['pembelian', 'transfer']);
        $r = DB::table('trade_lines')->where('doc', $p->id)->lockForUpdate()->find($v['line'] ?? 0);
        $qty = (float) ($v['qty'] ?? 0);
        I::check($r && $qty > 0 && $qty <= round($r->qty - $r->processed, 3) && filled($v['note'] ?? null), 'Periksa baris, jumlah tersisa dan alasan retur.');
        $s = json_decode($r->snapshot, true);
        $portion = fn ($n) => (int) (round($n * ($r->processed + $qty) / $r->qty) - round($n * $r->processed / $r->qty));
        $amount = $portion($r->total);
        $cost = $portion($r->cost);
        $s['vat'] = $portion($s['vat'] ?? 0);
        if ($sale) {
            $skip = (float) $r->processed;
            $need = $qty;
            $lots = [];
            foreach ($s['lots'] as $lot) {
                $take = min($need, max(0, $lot['qty'] - $skip));
                $skip = max(0, $skip - $lot['qty']);
                if ($take > 0) {
                    DB::table('balances')->where('id', $lot['id'])->increment('returned', $take);
                    $lots[] = ['id' => $lot['id'], 'qty' => $take, 'cost' => $lot['cost']];
                    $need = round($need - $take, 3);
                }
            }
            if ($lots) {
                $cost = round(collect($lots)->sum(fn ($lot) => $lot['qty'] * $lot['cost']));
            }
            $s['lots'] = $lots;
            if ($lots) {
                $this->update(['status' => 'Inspeksi']);
            }
        } else {
            $b = DB::table('balances')->lockForUpdate()->find($s['balance']);
            I::check($b->{$s['target']} >= $qty, 'Saldo lot tidak cukup.');
            DB::table('balances')->where('id', $b->id)->decrement($s['target'], $qty);
        }
        DB::table('trade_lines')->where('id', $r->id)->increment('processed', $qty);
        $offset = min($amount, $p->remaining);
        if ($offset) {
            DB::table('trade_docs')->where('id', $p->id)->update(['remaining' => $p->remaining - $offset, 'status' => $p->remaining == $offset ? 'Lunas' : 'Sebagian']);
        }
        $refund = $amount - $offset;
        $detail = json_decode($p->details, true);
        if ($refund && $p->method === 'RFID') {
            $card = $this->data('nfc',$detail['card']);
            CardLedger::apply(['code' => $card['code'], 'amount' => $refund, 'reference' => $this->number, 'operation' => 'refund', 'token' => $v['token']],$detail['member']);
        } elseif ($refund && $p->kind !== 'transfer') {
            $this->flow($sale ? ($p->method === 'Transfer' ? 'Bank' : 'Kasir') : ($detail['account'] ?? 'Kasir'),$sale ? -$refund : $refund,'Retur '.$p->number);
        }
        $this->line($r->product,$qty,$amount,$cost,$s,$r->id);
        $this->update(['amount' => $amount, 'parent' => $p->id, 'method' => $p->method, 'details' => json_encode(['note' => $v['note'], 'reference' => $p->number, 'offset' => $offset, 'refund' => $refund])]);
    }
}
