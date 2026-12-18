<?php

namespace App;

use App\Inventory as I;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffLedger
{
    const TYPES = ['aktiva' => ['jenis' => 'aktiva', 'nilai' => 'susut'], 'karyawan' => ['data' => 'pegawai', 'jabatan' => 'jabatan', 'absensi' => 'absensi', 'gaji' => 'gaji', 'kasbon' => 'kasbon', 'akun' => 'akun'], 'biaya' => ['data' => 'biaya', 'jenis' => 'jenis']];

    const MONEY = 'required|integer|min:0|max:99999999999';

    const FUND = 'required|in:Kasir,Bank,Brankas';

    public static function query(string $kind)
    {
        return DB::table('staff_entries')->where('kind', $kind)->where('cancelled', false);
    }

    public static function rows(string $kind): Collection
    {
        return self::query($kind)->orderByDesc('id')->get()->map(function ($r) {
            return ['id' => $r->id, 'doc' => $r->doc, 'revision' => $r->revision, 'employee' => $r->employee, 'category' => $r->category, 'day' => $r->day, 'amount' => (int) $r->amount, 'remaining' => (int) $r->remaining, 'time' => $r->created_at] + json_decode($r->data, true);
        });
    }

    private function find(string $kind, int $id): object
    {
        $r = self::query($kind)->lockForUpdate()->find($id);
        I::check((bool) $r, 'Data tidak tersedia. Muat ulang halaman.');

        return $r;
    }

    private function post(string $kind, string $number, string $fund, int $flow, int $expense, ?int $parent = null): int
    {
        $user = auth()->user();
        $shift = $fund === 'Kasir' ? DB::table('trade_docs')->where(['kind' => 'saldo', 'actor' => $user->id, 'status' => 'Buka'])->value('id') : null;
        I::check($fund !== 'Kasir' || $shift !== null, 'Buka Saldo Awal terlebih dahulu untuk menggunakan kas kasir.');
        $number = $number.'-'.strtoupper(Str::random(5));
        $id = DB::table('trade_docs')->insertGetId(['token' => Str::uuid()->toString(), 'fingerprint' => hash('sha256', $number), 'number' => $number, 'actor' => $user->id, 'tenant' => $user->tenant, 'operator' => $user->name, 'kind' => $kind, 'shift' => $shift, 'status' => 'Selesai', 'method' => $fund === 'Bank' ? 'Transfer' : 'Cash', 'parent' => $parent, 'amount' => abs($flow), 'details' => json_encode(['expense' => $expense]), 'created_at' => now(), 'updated_at' => now()]);
        if ($flow) {
            DB::table('cash_flows')->insert(['doc' => $id, 'account' => $fund, 'amount' => $flow, 'label' => ucfirst(str_replace('-', ' ', $kind)), 'created_at' => now(), 'updated_at' => now()]);
        }

        return $id;
    }

    private function loanChange(int $id, int $payment): void
    {
        $loan = $this->find('kasbon', $id);
        $balance = (int) $loan->remaining - $payment;
        I::check($balance >= 0 && $balance <= $loan->amount, 'Pembayaran melebihi sisa kasbon.');
        self::query('kasbon')->where('id', $id)->update(['remaining' => $balance, 'updated_at' => now(), 'revision' => $loan->revision + 1]);
    }

    private function reverse(object $row): void
    {
        $d = json_decode($row->data, true);
        if ($row->kind === 'kasbon') {
            I::check($row->amount == $row->remaining, 'Kasbon dengan pembayaran tidak dapat diubah.');
        }
        if ($row->kind === 'gaji') {
            foreach ($d['settlements'] as $loan => $paid) {
                $this->loanChange($loan, -$paid);
            }
        }
        if ($row->doc) {
            $doc = DB::table('trade_docs')->find($row->doc);
            $flow = DB::table('cash_flows')->where('doc', $row->doc)->value('amount') ?? 0;
            $this->post('batal-'.$row->kind, 'REV-'.$d['code'], $d['fund'], -$flow, -json_decode($doc->details, true)['expense'], $row->doc);
            DB::table('trade_docs')->where('id', $row->doc)->update(['status' => 'Dikoreksi']);
        }
    }

    private function attendanceUnlocked(int $employee, string $date): void
    {
        I::check(! self::query('gaji')->where('slot', 'gaji:'.$employee.':'.substr($date, 0, 7))->exists(), 'Slip gaji bulan ini sudah dibuat. Koreksi slip sebelum mengubah absensi.');
    }

    public function save(string $kind, array $input): int
    {
        $meta = validator($input, ['op' => 'required|in:save,delete,pay,schedule', 'id' => 'nullable|integer|min:1', 'token' => 'required|uuid', 'revision' => 'required_with:id|integer'])->validate();

        return DB::transaction(function () use ($kind, $input, $meta) {
            DB::table('users')->orderBy('id')->lockForUpdate()->first();
            $hash = hash('sha256', json_encode([$kind, $input]));
            $prior = DB::table('events_pos')->where('token', $meta['token'])->first();
            if ($prior) {
                I::check($prior->actor === auth()->id() && (json_decode($prior->details, true)['hash'] ?? null) === $hash, 'Token sudah terpakai.');

                return $prior->subject;
            }
            $op = $meta['op'];
            $row = ! empty($meta['id']) ? $this->find($kind, $meta['id']) : null;
            if ($row) {
                I::check($row->revision == $meta['revision'], 'Data telah berubah. Muat ulang sebelum melanjutkan.');
            }
            $old = $row ? json_decode($row->data, true) : [];
            if ($row && $kind === 'absensi') {
                $this->attendanceUnlocked($row->employee, $row->day);
            }
            if ($op === 'delete') {
                I::check((bool) $row, 'Pilih data.');
                I::check(! DB::table('staff_entries')->where('cancelled', false)->where(fn ($q) => $q->where('employee', $row->id)->orWhere('category', $row->id))->exists(), 'Data masih digunakan.');
                $this->reverse($row);
                self::query($kind)->where('id', $row->id)->update(['cancelled' => true, 'slot' => null, 'updated_at' => now()]);
                $id = $row->id;
            } elseif ($op === 'schedule') {
                I::check($kind === 'pegawai' && $row, 'Pilih karyawan.');
                $v = validator($input, ['schedule' => 'present|array|max:7', 'schedule.*' => 'array:start,end,day', 'schedule.*.day' => 'required|integer|between:1,7|distinct', 'schedule.*.start' => 'required|date_format:H:i', 'schedule.*.end' => 'required|date_format:H:i'])->validate();
                foreach ($v['schedule'] as $s) {
                    I::check($s['end'] > $s['start'], 'Jam pulang harus setelah jam datang.');
                }
                $id = $row->id;
                $old['schedule'] = $v['schedule'];
                self::query($kind)->where('id', $id)->update(['data' => json_encode($old), 'revision' => $row->revision + 1, 'updated_at' => now()]);
            } elseif ($op === 'pay') {
                I::check($kind === 'kasbon' && $row, 'Pilih kasbon.');
                $v = validator($input, ['payment' => 'required|integer|min:1', 'fund' => self::FUND])->validate();
                $this->loanChange($row->id, $v['payment']);
                $id = $row->id;
                $this->post('bayar-kasbon', 'BYR-'.$old['code'], $v['fund'], $v['payment'], 0, $row->doc);
            } else {
                if ($row) {
                    $this->reverse($row);
                }
                $id = $this->write($kind, $input, $row, $old);
            }
            I::event($kind.' '.$op, $id, ['hash' => $hash], $meta['token']);

            return $id;
        }, 3);
    }

    private function write(string $kind, array $input, ?object $row, array $old): int
    {
        $employeeRule = 'required|integer|min:1';
        $money = self::MONEY;
        $name = 'required|string|max:125';
        $rules = match ($kind) {
            'jabatan' => ['name' => $name, 'allowance' => $money],
            'jenis' => ['name' => $name],
            'aktiva' => ['name' => $name, 'amount' => 'required|integer|min:1|max:99999999999'],
            'susut' => ['category' => $employeeRule, 'note' => 'required|string|max:600', 'amount' => 'required|integer|min:1|max:99999999999'],
            'akun' => ['name' => $name, 'type' => 'required|in:Penghasilan,Potongan', 'amount' => $money],
            'pegawai' => ['name' => $name, 'gender' => 'required|in:Laki-Laki,Perempuan', 'category' => $employeeRule, 'birthplace' => 'nullable|string|max:100', 'birthdate' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'address' => 'nullable|string|max:600', 'phone' => 'nullable|string|max:28', 'base' => $money, 'transport' => $money, 'meal' => $money],
            'absensi' => ['employee' => $employeeRule, 'day' => 'required|date_format:Y-m-d|before_or_equal:today', 'start' => 'required|date_format:H:i', 'end' => 'required|date_format:H:i|after:start'],
            'gaji' => ['employee' => $employeeRule, 'month' => 'required|date_format:Y-m', 'fund' => self::FUND, 'components' => 'nullable|array', 'components.*' => $money, 'deduct' => $money, 'expected' => $money],
            'kasbon' => ['employee' => $employeeRule, 'day' => 'required|date_format:Y-m-d|before_or_equal:today', 'amount' => 'required|integer|min:1|max:99999999999', 'fund' => self::FUND],
            'biaya' => ['category' => $employeeRule, 'note' => 'required|string|max:600', 'amount' => 'required|integer|min:1|max:99999999999', 'method' => 'required|in:Cash,Transfer', 'fund' => self::FUND],
        };
        $v = validator($input, $rules, ['required' => ':attribute wajib diisi.', 'min' => ':attribute terlalu kecil.', 'after' => 'Jam pulang harus setelah jam datang.'])->validate();
        $slot = null;
        $doc = null;
        $amount = (int) ($v['amount'] ?? 0);
        $remaining = 0;
        $employee = $v['employee'] ?? null;
        $category = $v['category'] ?? null;
        $day = $v['day'] ?? null;
        if (in_array($kind, ['jabatan', 'jenis', 'akun', 'aktiva'])) {
            $slot = $kind.':'.Str::lower(Str::squish($v['name']));
        }
        if (isset($category)) {
            $cat = $this->find(match ($kind) {
                'pegawai' => 'jabatan','susut' => 'aktiva',default => 'jenis'
            }, $category);
            $v['categoryName'] = json_decode($cat->data, true)['name'];
        }
        if ($kind === 'aktiva' || $kind === 'susut') {
            $asset = $kind === 'aktiva' ? ($row->id ?? 0) : $category;
            $used = self::query('susut')->where('category', $asset)->whereNot('id', $row->id ?? 0)->sum('amount');
            I::check($kind === 'aktiva' ? $amount >= $used : $used + $amount <= $cat->amount, 'Total penyusutan melebihi harga aktiva.');
            if ($kind === 'susut') {
                $v['code'] = $old['code'] ?? 'AT'.now()->format('ymdHis').random_int(100, 999);
                $doc = $this->post('susut', $v['code'], 'Brankas', 0, $amount);
                $v['fund'] = 'Brankas';
            }
        }
        if ($employee) {
            $person = $this->find('pegawai', $employee);
            $staff = json_decode($person->data, true);
            $v['person'] = $staff['name'];
            $v['staffCode'] = $staff['code'];
        }
        if (in_array($kind, ['gaji', 'biaya', 'kasbon', 'pegawai'])) {
            $prefix = match ($kind) {
                'gaji' => 'SL','kasbon' => 'KSBN','biaya' => 'BY',default => 'K'
            };
            $v['code'] = $old['code'] ?? $prefix.now()->format('ymdHis').random_int(100, 999);
            $v['operator'] = auth()->user()->name;
        }
        if ($kind === 'pegawai') {
            $v['schedule'] = $old['schedule'] ?? [];
        }
        if ($kind === 'absensi') {
            $this->attendanceUnlocked($employee, $day);
            $slot = 'absensi:'.$employee.':'.$day;
            $v['minutes'] = (strtotime($v['end']) - strtotime($v['start'])) / 60;
        }
        if ($kind === 'gaji') {
            $slot = 'gaji:'.$employee.':'.$v['month'];
            $day = $v['month'].'-01';
            $job = json_decode($this->find('jabatan', $person->category)->data, true);
            $days = self::query('absensi')->where('employee', $employee)->whereBetween('day', [$day, date('Y-m-t', strtotime($day))])->count();
            $v['breakdown'] = ['Gaji pokok' => (int) $staff['base'], 'Tunjangan jabatan' => (int) $job['allowance'], 'Transport · '.$days.' hari' => $days * $staff['transport'], 'Makan · '.$days.' hari' => $days * $staff['meal']];
            $requested = $v['components'] ?? [];
            $accounts = self::rows('akun');
            I::check(! array_diff(array_keys($requested), $accounts->pluck('id')->all()), 'Komponen gaji berubah. Muat ulang.');
            foreach ($accounts as $a) {
                $value = (int) ($requested[$a['id']] ?? $a['amount']);
                $v['breakdown']['Akun · '.$a['name']] = $a['type'] === 'Penghasilan' ? $value : -$value;
            }
            $v['gross'] = array_sum($v['breakdown']);
            $amount = $v['gross'] - $v['deduct'];
            I::check($v['expected'] == $amount && $amount >= 0, 'Total gaji berubah atau negatif. Periksa komponen.');
            $v['settlements'] = [];
            $unpaid = (int) $v['deduct'];
            foreach (self::query('kasbon')->where('employee', $employee)->where('remaining', '>', 0)->orderBy('day')->orderBy('id')->lockForUpdate()->get() as $loan) {
                if (! $unpaid) {
                    break;
                }
                $paid = min($loan->remaining, $unpaid);
                $this->loanChange($loan->id, $paid);
                $v['settlements'][$loan->id] = $paid;
                $unpaid -= $paid;
            }
            I::check(! $unpaid, 'Potongan melebihi sisa kasbon.');
            $doc = $this->post($kind, $v['code'], $v['fund'], -$amount, $v['gross']);
        }
        if ($kind === 'kasbon') {
            $remaining = $amount;
            $doc = $this->post($kind, $v['code'], $v['fund'], -$amount, 0);
        }
        if ($kind === 'biaya') {
            I::check(($v['method'] === 'Transfer') === ($v['fund'] === 'Bank'), 'Transfer menggunakan bank. Tunai menggunakan kasir atau brankas.');
            $doc = $this->post($kind, $v['code'], $v['fund'], -$amount, $amount);
        }
        if ($slot !== null) {
            I::check(! self::query($kind)->whereNot('id', $row->id ?? 0)->where('slot', $slot)->exists(), 'Nama, absensi harian atau slip periode ini sudah terdaftar.');
        }
        $data = json_encode($v);
        $values = compact('slot', 'kind', 'data', 'employee', 'category', 'day', 'amount', 'remaining', 'doc') + ['updated_at' => now(), 'revision' => ($row->revision ?? 0) + 1];
        if ($row) {
            self::query($kind)->where('id', $row->id)->update($values);

            return $row->id;
        }

        return DB::table('staff_entries')->insertGetId($values + ['created_at' => now()]);
    }
}
