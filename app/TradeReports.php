<?php

namespace App;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TradeReports
{
    public static function document(int $id): ?array
    {
        $document = DB::table('trade_docs')->find($id);
        if (! $document) {
            return null;
        }

        $details = json_decode($document->details, true);
        $flow = DB::table('cash_flows')->where('doc', $id)->first();

        return ['id' => $document->id, 'kind' => $document->kind, 'number' => $document->number, 'status' => $document->status, 'time' => $document->created_at, 'operator' => $document->operator, 'actor' => $document->actor, 'shift' => $document->shift, 'parent' => $document->parent, 'method' => $document->method, 'amount' => $document->amount, 'remaining' => $document->remaining, 'flow' => $flow?->amount ?? 0, 'ledger' => $flow?->account, 'label' => $flow?->label, 'lines' => DB::table('trade_lines')->where('doc', $id)->get()->map(fn ($line) => ['id' => $line->id, 'product' => $line->product, 'qty' => (float) $line->qty, 'processed' => (float) $line->processed, 'total' => $line->total, 'hpp' => $line->cost] + json_decode($line->snapshot, true))->values()->all()] + $details;
    }

    public static function docs(array $kinds = [], ?string $from = null, ?string $to = null, bool $private = false): Collection
    {
        $q = DB::table('trade_docs')->orderByDesc('id');
        if ($from) {
            $q->where('created_at', '>=', $from.' 00:00:00');
        }
        if ($to) {
            $q->where('created_at', '<=', $to.' 23:59:59');
        }
        if ($kinds) {
            $q->whereIn('kind', $kinds);
        }
        if ($private || auth()->user()->hasRole('Kasir Tenant')) {
            $q->where('actor', auth()->id());
        }
        $docs = $q->get();
        $lines = DB::table('trade_lines')->whereIn('doc', $docs->pluck('id'))->get()->groupBy('doc');
        $flows = DB::table('cash_flows')->whereIn('doc', $docs->pluck('id'))->get()->keyBy('doc');

        return $docs->map(function ($d) use ($lines, $flows) {
            $a = json_decode($d->details, true);
            unset($a['card']);
            $f = $flows->get($d->id);

            return ['id' => $d->id, 'kind' => $d->kind, 'number' => $d->number, 'status' => $d->status, 'time' => $d->created_at, 'operator' => $d->operator, 'actor' => $d->actor, 'shift' => $d->shift, 'parent' => $d->parent, 'method' => $d->method, 'amount' => $d->amount, 'remaining' => $d->remaining, 'flow' => $f?->amount ?? 0, 'ledger' => $f?->account, 'label' => $f?->label, 'lines' => $lines->get($d->id, collect())->map(fn ($l) => ['id' => $l->id, 'product' => $l->product, 'qty' => (float) $l->qty, 'processed' => (float) $l->processed, 'total' => $l->total, 'hpp' => $l->cost] + json_decode($l->snapshot, true))->values()->all()] + $a;
        });
    }

    public static function publicDoc(array $doc): array
    {
        foreach ($doc['lines'] as &$line) {
            unset($line['hpp'],$line['cost'],$line['lots']);
        }

        return $doc;
    }

    public static function account(Collection $docs, string $account): Collection
    {
        return $docs->filter(fn ($d) => $d['ledger'] === $account || ($account === 'Brankas' && $d['kind'] === 'brankas' && ($d['direction'] ?? '') === 'Setoran'))->map(function ($d) use ($account) {
            if ($account === 'Brankas' && $d['kind'] === 'brankas' && ($d['direction'] ?? '') === 'Setoran') {
                $d['flow'] = $d['amount'];
            }
            $d['in'] = max(0, $d['flow']);
            $d['out'] = max(0, -$d['flow']);

            return $d;
        })->values();
    }

    public function make(string $key, array $filter): array
    {
        $from = $filter['from'] ?? today()->startOfMonth()->toDateString();
        $to = $filter['to'] ?? today()->toDateString();
        $rows = [];
        $totals = [];
        $cards = [];
        $warning = '';
        if ($key === 'nfc') {
            $rows = DB::table('card_entries as e')->join('records as c', 'c.id', '=', 'e.card_id')->join('users as u', 'u.id', '=', 'e.actor')->whereBetween('e.created_at', [$from.' 00:00:00', $to.' 23:59:59'])->orderByDesc('e.id')->get(['e.created_at as Tanggal', 'c.identity', 'e.operation as Operasi', 'e.opening as Awal', 'e.amount as Nominal', 'e.closing as Akhir', 'e.reference as Ref', 'u.name as Petugas'])->map(function ($r) {
                $a = (array) $r;
                unset($a['identity']);

                return ['Kartu' => '•••'.substr($r->identity, -3)] + $a;
            });

            return compact('rows', 'totals', 'cards', 'warning');
        }
        $docs = self::docs([], in_array($key, ['neraca', 'dana']) ? null : $from, in_array($key, ['neraca', 'dana']) ? null : $to);
        if ($key === 'dana') {
            $bank = self::account($docs, 'Bank')->where('flow', '>', 0)->where('method', 'Transfer');
            foreach (['Total Dana' => null, 'Dana Hari Ini' => today(), 'Dana Bulan Ini' => today()->startOfMonth(), 'Dana Tahun Ini' => today()->startOfYear()] as $title => $date) {
                $cards[$title] = $bank->filter(fn ($d) => ! $date || $d['time'] >= $date->toDateTimeString())->sum('flow');
            }
            $rows = $bank->filter(fn ($d) => $d['time'] >= $from && $d['time'] <= $to.' 23:59:59')->map(fn ($d) => ['Tanggal' => $d['time'], 'Total' => $d['flow'], 'Keterangan' => $d['label'].' · '.$d['number']])->values();

            return compact('rows', 'cards', 'totals', 'warning');
        }
        if ($key === 'neraca') {
            $docs = $docs->where('time', '<=', $to.' 23:59:59');
        }
        $sales = $docs->where('kind', 'kasir');
        $returns = $docs->where('kind', 'retur');
        $cash = self::account($docs, 'Kasir');
        $bank = self::account($docs, 'Bank');
        $safe = self::account($docs, 'Brankas');
        $byItem = [];
        $vat = 0;
        $cost = 0;
        $refunded = 0;
        $suppliers = DB::table('records')->where('kind', 'supplier')->pluck('data', 'id');
        foreach ($docs->whereIn('kind', ['kasir', 'retur']) as $d) {
            $sign = $d['kind'] === 'kasir' ? 1 : -1;
            foreach ($d['lines'] as $l) {
                if ($key === 'penjualan') {
                    foreach (['supplier', 'jenis', 'sub'] as $k) {
                        if (! empty($filter[$k]) && ($l[$k] ?? 0) != $filter[$k]) {
                            continue 2;
                        }
                    }
                }
                $group = match ($key) {
                    'lantai' => $l['floor'],'tenant','hasil' => $l['tenant'],default => $l['product']
                };
                if (! isset($byItem[$group])) {
                    $byItem[$group] = match ($key) {
                        'lantai' => ['Lantai' => $group],'tenant','hasil' => ['Tenant' => $group],default => ['Barang' => $l['name'], 'Supplier' => json_decode($suppliers[$l['supplier'] ?? 0] ?? '{}')->name ?? '—']
                    };
                    $byItem[$group] += ['Terjual' => 0, 'HPP' => 0, 'Omzet' => 0, 'Margin' => 0];
                }
                $n = $sign * ($l['total'] - $l['vat']);
                $vat += $sign * $l['vat'];
                $cost += $sign * $l['hpp'];
                if ($sign < 0) {
                    $refunded -= $n;
                }
                $byItem[$group]['Terjual'] += $sign * $l['qty'];
                $byItem[$group]['HPP'] += $sign * $l['hpp'];
                $byItem[$group]['Omzet'] += $n;
                $byItem[$group]['Margin'] += $n - $sign * $l['hpp'];
            }
        }
        $omzet = collect($byItem)->sum('Omzet');
        $margin = $omzet - $cost;
        switch ($key) {
            case 'penjualan':case 'lantai':case 'tenant':case 'hasil':
                if ($key === 'penjualan') {
                    foreach ($byItem as &$row) {
                        $row['HPP per produk'] = $row['Terjual'] ? round($row['HPP'] / $row['Terjual']) : '—';
                    }unset($row);
                }
                $rows = collect($byItem)->sortBy('Terjual', SORT_REGULAR, ($filter['sort'] ?? 'desc') === 'desc')->values();
                $totals = ['Omzet bersih' => $omzet, 'HPP' => $cost, 'Retur' => $refunded, 'Margin' => $margin, 'Persentase margin' => $omzet ? round($margin * 100 / $omzet, 2).'%' : '—'];
                if ($key === 'hasil') {
                    $warning = 'Dasar simulasi memakai omzet bersih. Persentase belum menjadi perjanjian final.';
                    $rate = (float) ($filter['rate'] ?? 0);
                    $rows = $rows->map(function ($r) use ($rate) {
                        $part = round($r['Omzet'] * $rate / 100);

                        return $r + ['Mitra' => $part, 'Toko' => $r['Omzet'] - $part];
                    });
                }
                break;
            case 'laba':
                $income = $docs->where('kind', 'lain')->where('flow', '>', 0)->sum('flow');
                $expenses = -$docs->where('kind', 'lain')->where('flow', '<', 0)->sum('flow');
                $wages = $docs->whereIn('kind', ['gaji', 'batal-gaji'])->sum('expense');
                $depreciation = $docs->whereIn('kind', ['susut', 'batal-susut'])->sum('expense');
                $operating = $docs->whereIn('kind', ['biaya', 'batal-biaya'])->sum('expense');
                $totals = ['Penjualan' => $sales->sum('gross'), 'Potongan penjualan' => $sales->sum('gross') - $sales->sum('net'), 'Retur penjualan' => $refunded, 'Pajak terpisah' => $vat, 'Diskon penjualan' => $sales->sum('discount'), 'Donasi terpisah' => $sales->sum('donation'), 'Penjualan bersih' => $omzet, 'Harga pokok penjualan' => $cost, 'Laba kotor' => $margin, 'Biaya gaji' => $wages, 'Biaya operasional' => $operating, 'Beban penyusutan' => $depreciation, 'Jumlah beban operasi' => $wages + $operating + $depreciation, 'Pendapatan lain' => $income, 'Pengeluaran lain' => $expenses, 'Laba bersih sementara' => $margin + $income - $expenses - $wages - $operating - $depreciation];
                $warning = 'Gaji dan biaya mengikuti tanggal pencatatan. Kasbon merupakan piutang. Periksa klasifikasi transaksi lain sebelum tutup buku.';
                break;
            case 'neraca':
                $debts = ['Piutang pelanggan' => ['piutang', 'kasir'], 'Utang supplier' => ['supplier', 'pembelian'], 'Utang lain' => ['tagihan']];
                $totals = ['Mutasi kas laci' => $cash->sum('flow'), 'Mutasi bank' => $bank->sum('flow'), 'Mutasi brankas' => $safe->sum('flow')];
                $adjustments = $docs->whereIn('kind', ['angsuran', 'retur', 'retur-beli'])->groupBy('parent');
                foreach ($debts as $label => $kinds) {
                    $totals[$label] = $docs->whereIn('kind', $kinds)->sum(function ($d) use ($adjustments) {
                        if ($d['kind'] === 'kasir' && $d['method'] !== 'Tempo') {
                            return 0;
                        }
                        $paid = in_array($d['kind'], ['kasir', 'pembelian']) ? ($d['paid'] ?? 0) : 0;

                        return $d['amount'] - $paid - $adjustments->get($d['id'], collect())->sum(fn ($r) => $r['kind'] === 'angsuran' ? $r['amount'] : $r['offset']);
                    });
                }
                $totals['Piutang kasbon'] = $docs->where('kind', 'kasbon')->sum('amount') - $docs->whereIn('kind', ['batal-kasbon', 'bayar-kasbon'])->sum('amount') - $docs->where('kind', 'gaji')->sum(fn ($d) => $d['expense'] - $d['amount']) + $docs->where('kind', 'batal-gaji')->sum(fn ($d) => -$d['expense'] - $d['amount']);
                $totals['Kewajiban saldo kartu'] = DB::table('card_entries')->where('created_at', '<=', $to.' 23:59:59')->selectRaw("coalesce(sum(case when operation='payment' then -cast(amount as signed) else amount end),0) as net")->value('net');
                $warning = 'Ringkasan pergerakan sampai tanggal akhir. Neraca belum lengkap tanpa saldo pembuka, aset, kewajiban dan ekuitas.';
                break;
            case 'kasir':
                foreach ($docs->where('kind', 'saldo') as $s) {
                    $end = $docs->where('kind', 'tutup')->firstWhere('parent', $s['id']);
                    $rows[] = ['Sesi' => $s['number'], 'Kasir' => $s['operator'], 'Awal' => $s['amount'], 'Kas sistem' => $cash->where('shift', $s['id'])->sum('flow'), 'Fisik' => $end['amount'] ?? '—', 'Selisih' => $end['difference'] ?? '—', 'Status' => $s['status']];
                }break;
            case 'moving':
                foreach ($docs as $d) {
                    foreach ($d['lines'] as $l) {
                        $qty = match ($d['kind']) {
                            'kasir','retur-beli' => -$l['qty'],'pembelian','transfer','retur' => $l['qty'],default => 0
                        };
                        if ($qty) {
                            $rows[] = ['Tanggal' => $d['time'], 'Ref' => $d['number'], 'Barang' => $l['name'], 'Jenis' => $d['kind'], 'Masuk' => max(0, $qty), 'Keluar' => max(0, -$qty)];
                        }
                    }
                }
                $warning = 'Pergerakan dari dokumen transaksi. Mutasi internal rak, penyesuaian dan saldo pembuka tidak termasuk.';
                break;
            default:
                foreach ($docs as $d) {
                    $rows[] = ['Tanggal' => $d['time'], 'Keterangan' => $d['label'] ?? $d['kind'], 'Ref' => $d['number'], 'Kasir' => $d['operator'], 'Metode' => $d['method'] ?? $d['ledger'] ?? '—', 'Nominal' => $d['amount'], 'Masuk' => max(0, $d['flow']), 'Keluar' => max(0, -$d['flow']), 'Status' => $d['status']];
                }
                if ($key === 'jurnal') {
                    $totals = ['Total transaksi penjualan (Non NFC)' => $sales->where('method', '!=', 'RFID')->sum('amount'), 'Penjualan NFC' => $sales->where('method', 'RFID')->sum('amount'), 'Jumlah saldo awal' => $docs->where('kind', 'saldo')->sum('amount'), 'Total barang retur' => $returns->sum('amount'), 'Penjualan tempo' => $sales->where('method', 'Tempo')->sum('amount'), 'Pelunasan tunai' => $cash->where('kind', 'angsuran')->sum('in'), 'Pelunasan transfer' => $bank->where('kind', 'angsuran')->sum('in'), 'Total transfer masuk' => $bank->sum('in'), 'Total transaksi lain' => $docs->where('kind', 'lain')->sum('flow'), 'Donasi' => $sales->sum('donation'), 'Penjualan setelah retur' => $sales->sum('amount') - $returns->sum('amount'), 'Pemindahan ke brankas' => $cash->where('kind', 'brankas')->sum('out'), 'Grand total uang kasir' => $cash->sum('flow'), 'Profit kotor' => $margin];
                    foreach ($sales->where('method', 'Transfer')->groupBy('channel') as $channel => $group) {
                        $totals['Transfer · '.$channel] = $group->sum('amount');
                    }
                }
        }

        return compact('rows', 'totals', 'cards', 'warning') + ['daily' => $key === 'jurnal' ? array_values($byItem) : []];
    }
}
