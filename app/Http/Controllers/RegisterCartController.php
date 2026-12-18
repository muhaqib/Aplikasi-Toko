<?php

namespace App\Http\Controllers;

use App\Inventory as I;
use App\TradeCatalog as C;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegisterCartController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $v = $request->validate(['shift' => 'required|integer', 'revision' => 'required|integer', 'remove' => 'nullable|integer', 'reason' => 'required_with:remove|string|max:200', 'items' => 'present|array|max:2000', 'items.*.id' => 'integer|required|distinct', 'items.*.qty' => 'numeric|required|decimal:0,3|gt:0|max:9999999']);

        return DB::transaction(function () use ($v) {
            DB::table('users')->orderBy('id')->lockForUpdate()->first();
            $shift = DB::table('trade_docs')->where(['kind' => 'saldo', 'status' => 'Buka'])->find($v['shift']);
            I::check((bool) $shift, 'Sesi telah ditutup.');
            $stored = DB::table('register_carts')->where('shift', $shift->id)->lockForUpdate()->first();
            I::check(($stored->revision ?? 0) == $v['revision'], 'Keranjang diubah di perangkat lain. Muat ulang halaman.');
            if (isset($v['remove'])) {
                abort_unless(C::can('transaksi', 'cart', 'batal'), 403);
                I::check((bool) $stored, 'Keranjang kosong.');
                $items = collect(json_decode($stored->items, true))->reject(fn ($r) => $r['id'] == $v['remove'])->values();
                I::event('Hapus cart', $shift->id, ['product' => $v['remove'], 'reason' => $v['reason']]);
            } else {
                abort_unless(C::can('transaksi', 'kasir', 'buat') && $shift->actor === auth()->id(), 403);
                $products = DB::table('records')->where('kind', 'barang')->whereIn('id', array_column($v['items'], 'id'))->get()->keyBy('id');
                $items = collect($v['items'])->map(function ($item) use ($products) {
                    $p = json_decode($products->get($item['id'])?->data ?? '{}', true);
                    I::check(($p['status'] ?? '') === 'Aktif', 'Barang tidak tersedia.');
                    if (auth()->user()->hasRole('Kasir Tenant')) {
                        abort_unless($p['tenant'] === auth()->user()->tenant, 403);
                    }

                    return ['id' => (int) $item['id'], 'qty' => (float) $item['qty'], 'name' => $p['name'], 'code' => $p['code'], 'price' => $p['price']];
                });
            }
            $rev = $v['revision'] + 1;
            DB::table('register_carts')->updateOrInsert(['shift' => $shift->id], ['revision' => $rev, 'items' => $items->toJson(), 'updated_at' => now()]);

            return response()->json(['revision' => $rev]);
        });
    }
}
