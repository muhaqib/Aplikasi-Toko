<?php

namespace App\Http\Controllers;

use App\CardLedger;
use App\Inventory;
use App\TradeCatalog as C;
use App\TradeReports as R;
use App\TradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TradeController extends Controller
{
    public function index(Request $request, string $area, string $kind): View
    {
        abort_unless(isset(C::GROUPS[$area][$kind]), 404);
        abort_unless(C::can($area, $kind), 403);
        $title = C::GROUPS[$area][$kind];
        $filter = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'supplier' => 'nullable|integer', 'jenis' => 'nullable|integer', 'sub' => 'nullable|integer', 'sort' => 'nullable|in:asc,desc', 'rate' => 'nullable|numeric|between:0,100']);
        $filter['from'] ??= ($kind === 'dana' ? '2000-01-01' : today()->startOfMonth()->toDateString());
        $filter['to'] ??= today()->toDateString();
        abort_if($filter['from'] > $filter['to'], 422, 'Rentang tanggal tidak valid.');
        $menu = C::groups()['master'];
        $cashier = auth()->user()->hasRole('Kasir Tenant');
        $own = $cashier || $kind === 'hold';
        $report = $area === 'laporan';
        $rights = array_values(array_filter(C::RIGHTS, fn ($a) => C::can($area, $kind, $a)));
        $shift = DB::table('trade_docs')->where(['kind' => 'saldo', 'actor' => auth()->id(), 'status' => 'Buka'])->value('id');
        $balance = $shift ? TradeService::drawer($shift) : 0;
        $cartRevision = 0;
        $cartItems = [];
        $products = [];
        $options = [];
        $lots = [];
        $rows = [];
        $sources = [];
        $cards = [];
        $totals = [];
        $warning = '';
        $daily = [];
        $catalog = DB::table('records')->where('kind', 'barang')->get();
        $stock = DB::table('balances')->get()->groupBy('product');
        $badge = 0;
        foreach ($catalog as $r) {
            $p = json_decode($r->data, true);
            if ($p['status'] !== 'Aktif' || ($cashier && $p['tenant'] !== auth()->user()->tenant)) {
                continue;
            }
            $p['stock'] = round($stock->get($r->id, collect())->sum('shelf'), 3);
            if ($p['tracked'] === 'Stok' && $p['stock'] <= 2) {
                $badge++;
            }
            if (! $report && in_array($kind, ['kasir', 'pembelian', 'request', 'transfer', 'po', 'opname'])) {
                if ($kind === 'kasir' || $cashier) {
                    unset($p['cost']);
                }
                $products[] = ['id' => $r->id] + $p;
                if ($kind === 'opname') {
                    foreach ($stock->get($r->id, []) as $l) {
                        $lots[] = $l;
                    }
                }
            }
        }
        foreach (['supplier', 'jenis', 'sub', 'tagihan', 'transfer', 'member'] as $ref) {
            if ($ref === 'member' && ($kind !== 'kasir' || $report)) {
                continue;
            }
            $options[$ref] = DB::table('records')->where('kind', $ref)->get()->map(fn ($r) => ['id' => $r->id] + collect(json_decode($r->data, true))->only(['name', 'code', 'discount', 'jenis'])->all())->values();
        }
        if ($report && $kind !== 'struk') {
            $result = (new R)->make($kind, $filter);
            $rows = $result['rows'];
            $totals = $result['totals'];
            $cards = $result['cards'];
            $warning = $result['warning'];
            $daily = $result['daily'] ?? [];
        } elseif ($report) {
            $rows = R::docs(['kasir'], $filter['from'], $filter['to'], $own)->map(fn ($d) => R::publicDoc($d));
        } elseif ($kind === 'kasir') {
            $cart = DB::table('register_carts')->where('shift', $shift)->first();
            $cartRevision = $cart->revision ?? 0;
            $cartItems = json_decode($cart->items ?? '[]', true);
            if ($request->filled('hold')) {
                $hold = R::docs(['hold'], null, null, true)->where('status', 'Hold')->firstWhere('id', (int) $request->query('hold'));
                abort_unless($hold, 409, 'Hold sudah diproses.');
                $sources = [R::publicDoc($hold)];
            }
        } else {
            $rows = match ($kind) {
                'brankas','bank','lain' => R::account(R::docs(), ['brankas' => 'Brankas', 'bank' => 'Bank', 'lain' => 'Kasir'][$kind]),
                'supplier','piutang' => R::docs($kind === 'supplier' ? ['supplier', 'pembelian'] : ['piutang', 'kasir'])->filter(fn ($d) => $d['kind'] === $kind || $d['method'] === 'Tempo' || ($d['kind'] === 'pembelian' && ($d['paid'] ?? 0) < $d['amount']))->values(),
                'cart' => DB::table('register_carts as c')->join('trade_docs as d', 'c.shift', '=', 'd.id')->where('d.status', 'Buka')->get(['c.*', 'd.operator'])->flatMap(fn ($c) => collect(json_decode($c->items, true))->map(fn ($i) => $i + ['operator' => $c->operator, 'shift' => $c->shift, 'revision' => $c->revision, 'amount' => $i['qty'] * $i['price'], 'lines' => []]))->values(),
                'pin' => R::docs(['opname', 'po', 'request'])->whereIn('status', ['Draf', 'Diajukan'])->values(),
                default => R::docs([$kind], null, null, $own)
            };
            if (in_array($kind, ['bank', 'lain', 'brankas'])) {
                $cards = ['Keluar' => $rows->sum('out'), 'Masuk' => $rows->sum('in'), 'Total' => $rows->sum('flow')];
                $rows = $rows->map(fn ($d) => collect($d)->only(['id', 'number', 'time', 'operator', 'label', 'in', 'out', 'status', 'kind', 'flow', 'reference'])->all());
            }
            if (in_array($kind, ['supplier', 'piutang', 'tagihan'])) {
                $cards = ['Total tagihan' => $rows->sum('amount'), 'Sudah bayar / koreksi' => $rows->sum('amount') - $rows->sum('remaining'), 'Sisa' => $rows->sum('remaining')];
            }
            if ($kind === 'saldo') {
                $rows = $rows->where('actor', auth()->id())->values();
            }
            if (in_array($kind, ['hold', 'cart', 'ongkir', 'piutang'])) {
                $rows = $rows->map(fn ($d) => R::publicDoc($d));
            }
            if (in_array($kind, ['retur', 'ongkir'])) {
                $sources = R::docs(['kasir'])->map(fn ($d) => R::publicDoc($d));
            }
            if ($kind === 'retur-beli') {
                $sources = R::docs(['pembelian', 'transfer']);
            }
            if (in_array($kind, ['pembelian', 'transfer'])) {
                $sources = R::docs([$kind === 'pembelian' ? 'po' : 'request'])->whereIn('status', ['Disetujui', 'Sebagian'])->values();
            }
            if ($kind === 'kinerja') {
                $options['daily'] = DB::table('trade_docs')->where('kind', 'kasir')->where('tenant', auth()->user()->tenant)->get(['created_at', 'details'])->groupBy(fn ($d) => substr($d->created_at, 0, 10))->map(function ($group) {
                    $voucher = $group->filter(fn ($d) => filled(json_decode($d->details, true)['promo'] ?? null))->count();

                    return ['ordinary' => $group->count() - $voucher, 'voucher' => $voucher];
                });
            }
            if ($kind === 'po') {
                $units = DB::table('trade_lines')->join('trade_docs', 'trade_docs.id', '=', 'trade_lines.doc')->where('kind', 'kasir')->whereBetween('trade_docs.created_at', [$filter['from'].' 00:00:00', $filter['to'].' 23:59:59'])->groupBy('product')->selectRaw('product,sum(qty) as sold')->pluck('sold', 'product');
                foreach ($products as &$item) {
                    $item['sold'] = (float) ($units[$item['id']] ?? 0);
                }
            }
        }
        $cfg = compact('cartRevision', 'cartItems', 'area', 'kind', 'filter', 'rights', 'shift', 'balance', 'products', 'options', 'lots', 'rows', 'sources', 'cards', 'totals', 'warning', 'daily') + ['csrf' => csrf_token(), 'operator' => auth()->user()->name, 'date' => today()->toDateString()];

        return view('trade', compact('cfg', 'menu', 'area', 'kind', 'title', 'badge', 'report'));
    }

    public function lookup(Request $request): JsonResponse
    {
        abort_unless(C::can('transaksi', 'kasir') && C::can('transaksi', 'kasir', 'buat'), 403);
        Inventory::check(DB::table('trade_docs')->where(['kind' => 'saldo', 'actor' => auth()->id(), 'status' => 'Buka'])->exists(), 'Buka sesi kasir terlebih dahulu.');
        $input = $request->validate(['code' => 'required|string|max:64']);
        [$card,$person,$data,$revision] = DB::transaction(fn () => CardLedger::apply(['operation' => 'lookup', 'code' => $input['code']]));
        Inventory::check($data['status'] === 'Aktif', 'Kartu tidak aktif.');

        return response()->json(['id' => $data['member'], 'member' => $person['code'], 'name' => $person['name'], 'balance' => $data['balance'], 'revision' => $revision])->header('Cache-Control', 'no-store');
    }

    public function save(Request $request, string $kind, TradeService $service): JsonResponse
    {
        abort_unless(isset(C::SALES[$kind]), 404);
        $op = $request->input('op', 'save');
        $actual = match ($op) {
            'save' => $kind,
            'close' => $kind === 'saldo' ? 'tutup' : abort(403),
            'hold' => $kind === 'kasir' ? 'hold' : abort(403),
            'pay' => in_array($kind, ['supplier', 'tagihan', 'piutang']) ? 'angsuran' : abort(403),
            'cancel' => in_array($kind, ['hold', 'po', 'opname', 'request', 'dpc']) ? 'batal' : abort(403),
            'approve' => in_array($kind, ['opname', 'po', 'request']) ? 'setujui' : abort(403),
            'restock' => $kind === 'retur' ? 'masuk' : abort(403),
            default => abort(404)
        };
        $right = match ($op) {
            'cancel' => 'batal','approve','restock' => 'setujui',default => 'buat'
        };
        abort_unless(C::can('transaksi', $kind) && C::can('transaksi', $kind, $right), 403);
        if (in_array($op, ['cancel', 'approve', 'pay'])) {
            $parent = DB::table('trade_docs')->find((int) $request->input('parent'));
            $expected = match ($kind) {
                'supplier' => ['supplier', 'pembelian'],'piutang' => ['piutang', 'kasir'],default => [$kind]
            };
            Inventory::check($parent && in_array($parent->kind, $expected), 'Dokumen asal tidak sesuai.');
        }
        $id = $service->run($actual, $request->all());
        $receipt = null;
        if ($actual === 'kasir') {
            $document = R::document($id);
            abort_unless($document, 404);
            $receipt = R::publicDoc($document);
        }

        return response()->json(['id' => $id, 'number' => DB::table('trade_docs')->where('id', $id)->value('number'), 'receipt' => $receipt]);
    }
}
