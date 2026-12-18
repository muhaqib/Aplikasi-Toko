<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Inventory
{
    public static function check(bool $valid, string $message, string $key = 'form'): void
    {
        if (! $valid) {
            throw ValidationException::withMessages([$key => $message]);
        }
    }

    public static function event(string $action, int $id, array $details = [], ?string $token = null): void
    {
        DB::table('events_pos')->insert(['actor' => auth()->id(), 'action' => $action, 'subject' => $id, 'details' => json_encode($details), 'token' => $token, 'created_at' => now()]);
    }

    public static function transfer(array $input): void
    {
        $v = validator($input, ['token' => 'required|uuid', 'balance' => 'required|integer', 'amount' => 'required|numeric|decimal:0,3|gt:0', 'direction' => 'required|in:in,out'])->validate();
        $b = DB::table('balances')->lockForUpdate()->find($v['balance']);
        self::check((bool) $b, 'Lot tidak ditemukan');
        if (DB::table('events_pos')->where('token', $v['token'])->lockForUpdate()->exists()) {
            return;
        }
        $p = json_decode(DB::table('records')->find($b->product)->data, true);
        self::check($p['tracked'] === 'Stok', 'Stok tidak dilacak');
        $from = $v['direction'] === 'in' ? 'warehouse' : 'shelf';
        $to = $from === 'shelf' ? 'warehouse' : 'shelf';
        self::check($v['amount'] <= $b->$from, 'Sisa stok lot '.$b->$from.'. Kurangi jumlah transfer.');
        DB::table('balances')->where('id', $b->id)->incrementEach([$from => -$v['amount'], $to => $v['amount']]);
        self::event('mutasi', $b->product, ['before' => $b, 'after' => DB::table('balances')->find($b->id), 'direction' => $v['direction'], 'amount' => $v['amount']], $v['token']);
    }

    public static function receive(int $id, array $data, ?array $old): void
    {
        $p = json_decode(DB::table('records')->find($data['barang'])->data, true);
        self::check($p['tracked'] === 'Stok', 'Barang nonstok tidak dapat diterima.');
        if (! $old) {
            self::check($data['stock'] > 0, 'Stok awal harus positif', 'stock');
            DB::table('balances')->insert(['product' => $data['barang'], 'lot' => $data['code'], 'warehouse' => $data['stock'], 'cost' => $p['cost'], 'price' => $p['price']]);
        } else {
            abort_unless(MasterData::allowed('gudang', 'koreksi'), 403);
            self::check(! empty($data['reason']), 'Isi alasan koreksi', 'reason');
            self::check($old['barang'] == $data['barang'] && $old['code'] === $data['code'], 'Identitas lot tetap.');
            $q = DB::table('balances')->where('lot', $old['code'])->where('product', $old['barang']);
            $b = $q->lockForUpdate()->first();
            self::check($b->warehouse == request('previous'), 'Stok berubah. Muat ulang.');
            $q->update(['warehouse' => $data['stock']]);
            self::event('koreksi', $id, ['before' => $b->warehouse, 'after' => $data['stock'], 'reason' => $data['reason']]);
        }
    }
}
