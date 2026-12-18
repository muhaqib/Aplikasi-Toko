<?php

namespace App;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SalesChart
{
    public function series(string $kind, ?string $from, ?string $to): array
    {
        $query = DB::table('trade_lines as l')->join('trade_docs as d', 'l.doc', '=', 'd.id')
            ->whereIn('d.kind', ['kasir', 'retur'])
            ->when($from, fn ($q) => $q->where('d.created_at', '>=', $from.' 00:00:00'))
            ->when($to, fn ($q) => $q->where('d.created_at', '<=', $to.' 23:59:59'))
            ->when(auth()->user()->hasRole('Kasir Tenant'), fn ($q) => $q->where('d.actor', auth()->id()))
            ->select(['l.id', 'l.product', 'l.snapshot', 'l.qty', 'l.total', 'd.created_at', 'd.kind']);
        $series = [];
        foreach ($query->lazyById(1000, 'l.id', 'id') as $line) {
            $item = json_decode($line->snapshot, true);
            $label = match ($kind) {
                'barang' => $item['name'],'bulan' => substr($line->created_at, 0, 7),'tahun' => substr($line->created_at, 0, 4)
            };
            $key = $kind === 'barang' ? $line->product : $label;
            $series[$key] ??= ['qty' => 0, 'sales' => 0, 'code' => $kind === 'barang' ? $item['code'] : ''];
            $series[$key]['label'] = $label;
            $sign = $line->kind === 'retur' ? -1 : 1;
            $series[$key]['qty'] += round($line->qty * 1000) * $sign;
            $series[$key]['sales'] += ($line->total - ($item['vat'] ?? 0)) * $sign;
        }
        if ($kind !== 'barang' && count($series)) {
            $first = CarbonImmutable::parse(min(array_keys($series)).($kind === 'tahun' ? '-01-01' : '-01'));
            $last = CarbonImmutable::parse(max(array_keys($series)).($kind === 'tahun' ? '-01-01' : '-01'));
            for ($date = $first; $date <= $last; $date = $kind === 'tahun' ? $date->addYear() : $date->addMonth()) {
                $label = $date->format($kind === 'tahun' ? 'Y' : 'Y-m');
                $series[$label] ??= ['label' => $label, 'code' => '', 'qty' => 0, 'sales' => 0];
            }
            ksort($series);
        } else {
            ksort($series, SORT_NUMERIC);
        }

        return array_values(array_map(function ($row) {
            $row['qty'] /= 1000;

            return $row;
        }, $series));
    }
}
