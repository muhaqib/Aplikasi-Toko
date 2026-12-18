<?php

namespace App\Http\Controllers;

use App\MasterData;
use App\TradeCatalog;
use App\TradeReports;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(TradeReports $reports)
    {
        $groups = TradeCatalog::groups();
        if (! array_filter($groups)) {
            return response()->view('login', ['denied' => true], 403);
        }
        $area = $kind = 'dashboard';
        $menu = $groups['master'];
        $sales = $groups['transaksi'];
        $reportsMenu = $groups['laporan'];
        $user = auth()->user();
        $own = $user->hasRole('Kasir Tenant');
        $cards = $warnings = $notes = $journal = $debts = $accounts = [];
        $badge = 0;
        if (isset($menu['barang']) || isset($menu['aset']) || isset($menu['peringatan'])) {
            $products = DB::table('records')->where('kind', 'barang')
                ->when($own, fn ($q) => $q->where('data->tenant', $user->tenant));
            if (isset($menu['aset'])) {
                $assets = DB::table('balances')->whereIn('product', (clone $products)->select('id'))
                    ->selectRaw('sum(shelf+warehouse) as units, sum((shelf+warehouse)*cost) as worth')->first();
                $cards[] = ['Total Asset Barang', $assets->units ?? 0, 'cyan', 'box-open', '/master/aset'];
                $cards[] = ['Total Asset Nilai', $assets->worth ?? 0, 'green', 'money-bill-wave', '/master/aset', true];
            }
            if (isset($menu['barang'])) {
                $cards[] = ['Total Produk', (clone $products)->count(), 'yellow', 'box-archive', '/master/barang'];
            }
            if (isset($menu['peringatan'])) {
                $stocks = DB::table('balances')->selectRaw('product, sum(shelf) as qty')->groupBy('product');
                $low = $products->leftJoinSub($stocks, 'stock', 'records.id', '=', 'stock.product')
                    ->where('data->tracked', 'Stok')->where('data->status', 'Aktif')->whereRaw('coalesce(qty,0)<=2');
                $badge = (clone $low)->count();
                foreach ($low->orderByRaw('coalesce(qty,0)')->orderByDesc('records.id')->limit(5)->get() as $row) {
                    $warnings[] = ['stock' => $row->qty ?? 0] + json_decode($row->data, true);
                }
            }
        }
        $today = today()->toDateString();
        if (isset($reportsMenu['penjualan']) || isset($reportsMenu['struk'])) {
            $sold = DB::table('trade_lines as l')->join('trade_docs as d', 'd.id', '=', 'l.doc')
                ->whereBetween('d.created_at', [$today.' 00:00:00', $today.' 23:59:59'])->whereIn('d.kind', ['kasir', 'retur'])
                ->when($own || ! isset($reportsMenu['penjualan']), fn ($q) => $q->where('d.actor', $user->id))
                ->selectRaw("sum(case when d.kind='retur' then -l.qty else l.qty end) as qty")->first();
            $cards[] = ['Produk Terjual Hari Ini', $sold->qty ?? 0, 'red', 'cart-shopping', isset($reportsMenu['penjualan']) ? "/laporan/penjualan?from=$today&to=$today" : '/laporan/struk'];
        }
        if (isset($menu['catatan'])) {
            $notes = DB::table('records')->where('kind', 'catatan')
                ->when(! $user->hasRole('Full Administrator'), fn ($q) => $q->where('owner', $user->id))
                ->orderByDesc('data->date')->orderByDesc('id')->limit(5)->pluck('data')->map(fn ($data) => json_decode($data, true));
        }
        if (isset($reportsMenu['jurnal'])) {
            $journal = $reports->make('jurnal', ['from' => $today, 'to' => $today])['totals'];
        }
        foreach (['piutang' => ['Piutang Dagang', 'kasir'], 'supplier' => ['Tagihan Supplier', 'pembelian']] as $key => [$title,$source]) {
            if (! isset($sales[$key])) {
                continue;
            }
            $docs = DB::table('trade_docs')->whereIn('kind', [$key, $source])->when($own, fn ($q) => $q->where('actor', $user->id))
                ->select(['kind', 'method', 'amount', 'remaining', 'details'])->cursor();
            $total = $left = 0;
            foreach ($docs as $doc) {
                if ($doc->kind === 'kasir' && $doc->method !== 'Tempo') {
                    continue;
                }
                if ($doc->kind === 'pembelian' && (json_decode($doc->details, true)['paid'] ?? 0) >= $doc->amount) {
                    continue;
                }
                $total += $doc->amount;
                $left += $doc->remaining;
            }
            $debts[$key] = [$title, $total, $left];
        }
        foreach (['bank' => 'Rekening Bank', 'brankas' => 'Kas Brankas'] as $key => $label) {
            if (! isset($sales[$key])) {
                continue;
            }
            $amount = DB::table('cash_flows as f')->join('trade_docs as d', 'd.id', '=', 'f.doc')
                ->when($own, fn ($q) => $q->where('d.actor', $user->id))->where('f.account', ucfirst($key))->sum('f.amount');
            if ($key === 'brankas') {
                $amount += DB::table('trade_docs')->where('kind', 'brankas')->where('details->direction', 'Setoran')
                    ->when($own, fn ($q) => $q->where('actor', $user->id))->sum('amount');
            }
            $accounts[$key] = [$label, $amount];
        }
        $canNote = isset($menu['catatan']) && MasterData::allowed('catatan', 'tambah');

        return view('dashboard',compact('area','kind','menu','badge','cards','warnings','notes','journal','debts','accounts','canNote','groups','today'));
    }
}
