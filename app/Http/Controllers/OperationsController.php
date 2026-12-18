<?php

namespace App\Http\Controllers;

use App\SalesChart;
use App\StaffLedger as Staff;
use App\TradeCatalog as C;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OperationsController extends Controller
{
    private function authorizePage(string $area, string $kind): void
    {
        abort_unless(isset(C::OPERATIONS[$area][$kind]), 404);
        abort_unless(C::can($area, $kind), 403);
    }

    public function index(Request $request, string $area, string $section): View
    {
        $kind = $section;
        $this->authorizePage($area, $kind);
        $title = match ($area) {
            'grafik' => 'Grafik Penjualan Per '.$kind,
            'aktiva' => $kind === 'nilai' ? 'Nilai Penyusutan Aktiva Tetap' : 'Jenis Aktiva Tetap',
            'karyawan' => match ($kind) {
                'gaji' => 'Data Gaji Karyawan','kasbon' => 'Data Kasbon',default => C::OPERATIONS[$area][$kind]
            },
            default => C::OPERATIONS[$area][$kind]
        };
        $menu = C::groups()['master'];
        $badge = 0;
        if (isset($menu['peringatan'])) {
            $stock = DB::table('balances')->selectRaw('product,sum(shelf) as qty')->groupBy('product')->pluck('qty', 'product');
            foreach (DB::table('records')->where('kind', 'barang')->cursor() as $r) {
                $p = json_decode($r->data, true);
                if (auth()->user()->hasRole('Kasir Tenant') && $p['tenant'] !== auth()->user()->tenant) {
                    continue;
                }
                if ($p['tracked'] === 'Stok' && $p['status'] === 'Aktif' && ($stock[$r->id] ?? 0) <= 2) {
                    $badge++;
                }
            }
        }
        $rights = array_values(array_filter(C::operationsRights($area), fn ($a) => C::can($area, $kind, $a)));
        if (in_array($area, ['pengaturan', 'histori'])) {
            return app(SettingsController::class)->page($request, compact('area', 'kind', 'title', 'menu', 'badge', 'rights'));
        }
        $filter = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        if (isset($filter['from'],$filter['to'])) {
            abort_if($filter['from'] > $filter['to'], 422);
        }
        $lists = [];
        $type = $area === 'grafik' ? 'grafik' : Staff::TYPES[$area][$kind];
        if ($type === 'grafik') {
            $rows = (new SalesChart)->series($kind, $filter['from'] ?? null, $filter['to'] ?? null);
        } else {
            $rows = Staff::rows($type);
            if ($type === 'susut') {
                $lists['jenis'] = Staff::rows('aktiva');
                $names = $lists['jenis']->pluck('name', 'id');
                $rows = $rows->map(fn ($r) => ['categoryName' => $names[$r['category']] ?? $r['categoryName']] + $r);
            }
            if ($type === 'biaya') {
                $lists['jenis'] = Staff::rows('jenis');
            }
            if (in_array($type, ['pegawai', 'gaji'])) {
                $lists['jobs'] = Staff::rows('jabatan');
            }
            if ($type === 'pegawai') {
                $rows = $rows->map(function ($r) use ($lists) {
                    $r['categoryName'] = $lists['jobs']->firstWhere('id', $r['category'])['name'] ?? '—';

                    return $r;
                });
            }
            if (in_array($type, ['kasbon', 'gaji', 'absensi'])) {
                $attributes = match ($type) {
                    'kasbon' => ['id', 'name', 'code'],
                    'gaji' => ['id', 'name', 'code', 'category', 'base', 'meal', 'transport'],
                    default => ['id', 'name', 'code', 'birthdate', 'birthplace', 'gender', 'address', 'schedule']
                };
                $lists['people'] = Staff::rows('pegawai')->map(fn ($r) => collect($r)->only($attributes)->all());
            }
            if ($type === 'gaji') {
                $lists['accounts'] = Staff::rows('akun');
                $lists['attendance'] = Staff::rows('absensi')->map(fn ($r) => ['employee' => $r['employee'], 'day' => $r['day']]);
                $lists['loans'] = Staff::rows('kasbon')->map(fn ($r) => ['employee' => $r['employee'], 'remaining' => $r['remaining']]);
            }
            if ($type === 'kasbon') {
                $payments = DB::table('trade_docs')->where('kind', 'bayar-kasbon')->get(['parent', 'amount', 'operator', 'created_at', 'number'])->groupBy('parent');
                $deductions = [];
                foreach (Staff::rows('gaji') as $slip) {
                    foreach ($slip['settlements'] as $loan => $amount) {
                        $deductions[$loan][] = ['created_at' => $slip['time'], 'operator' => $slip['operator'], 'amount' => $amount, 'number' => $slip['code']];
                    }
                }
                $rows = $rows->map(fn ($r) => $r + ['payments' => $payments->get($r['doc'], collect())->concat($deductions[$r['id']] ?? [])->sortBy('created_at')->values()]);
            }
        }
        $cfg = compact('area', 'kind', 'type', 'rows', 'lists', 'rights', 'filter', 'title') + ['date' => today()->toDateString(), 'csrf' => csrf_token()];

        return view('operations', compact('area', 'kind', 'type', 'title', 'menu', 'badge', 'cfg'));
    }

    public function save(Request $request, string $area, string $kind, Staff $service): JsonResponse
    {
        $this->authorizePage($area, $kind);
        $type = Staff::TYPES[$area][$kind];
        $right = match ($request->input('op')) {
            'delete' => 'hapus','schedule','pay' => 'ubah',default => $request->filled('id') ? 'ubah' : 'buat'
        };
        abort_unless(C::can($area, $kind, $right), 403);

        return response()->json(['id' => $service->save($type, $request->all())]);
    }
}
