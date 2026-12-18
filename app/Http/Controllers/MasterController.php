<?php

namespace App\Http\Controllers;

use App\Inventory as I;
use App\MasterData as M;
use App\Models\User;
use App\TradeCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class MasterController extends Controller
{
    private function guard(string $kind, string $action = 'lihat'): void
    {
        abort_unless(auth()->user()->active, 403);
        abort_unless(isset(M::MENU[$kind]), 404);
        abort_unless(M::allowed($kind) && M::allowed($kind, $action), 403);
        if (in_array($kind, ['akses', 'kasir']) && $action !== 'lihat') {
            abort_unless(auth()->user()->hasRole('Full Administrator'), 403);
        }
    }

    public function home()
    {
        foreach (M::MENU as $k => $name) {
            if (M::allowed($k)) {
                return redirect()->route('master', $k);
            }
        }

        foreach (TradeCatalog::groups() as $area => $links) {
            if ($links) {
                return redirect('/'.$area.'/'.array_key_first($links));
            }
        }

        return response()->view('login', ['denied' => true], 403);
    }

    private function records(string $kind)
    {
        return DB::table('records')->where('kind', $kind);
    }

    private function values(string $kind)
    {
        $q = $this->records($kind);
        if ($kind === 'catatan' && ! auth()->user()->hasRole('Full Administrator')) {
            $q->where('owner', auth()->id());
        }

        return $q->orderByDesc('id')->get()->map(fn ($r) => ['id' => $r->id, 'revision' => $r->revision, 'created' => date('d/m/Y', strtotime($r->created_at))] + json_decode($r->data, true));
    }

    private function products()
    {
        $products = $this->values('barang');
        if (auth()->user()->hasRole('Kasir Tenant')) {
            $products = $products->where('tenant', auth()->user()->tenant);
        }

        return $products->keyBy('id');
    }

    public function index(string $kind)
    {
        $this->guard($kind);
        $admin = auth()->user()->hasRole('Full Administrator');
        $menu = array_filter(M::MENU, fn ($label, $k) => M::allowed($k), ARRAY_FILTER_USE_BOTH);
        $actions = array_values(array_filter(M::ACTIONS, fn ($a) => M::allowed($kind, $a)));
        $products = $this->products();
        $lots = DB::table('balances')->whereIn('product', $products->keys())->get();
        $group = $lots->groupBy('product');
        $products = $products->map(function ($p) use ($group) {
            $p['stock'] = round($group->get($p['id'], collect())->sum('shelf'), 3);
            $p['margin'] = $p['price'] ? round(100 * ($p['price'] - $p['cost']) / $p['price'], 2) : null;

            return $p;
        });
        $low = $products->filter(fn ($p) => $p['tracked'] === 'Stok' && $p['status'] === 'Aktif' && $p['stock'] <= 2);
        $badge = $low->count();
        $options = M::OPTIONS;
        foreach (['jenis', 'sub', 'supplier', 'tipe', 'lantai'] as $ref) {
            $options[$ref] = $this->values($ref)->map(fn ($r) => array_intersect_key($r, array_flip(['id', 'name', 'jenis', 'groups', 'discount'])))->values();
        }
        $options['groups'] = $options['jenis'];
        $options['barang'] = $products->map(fn ($p) => ['id' => $p['id'], 'name' => '['.$p['code'].'] '.$p['name']] + (in_array($kind, ['gudang', 'promo']) && ! auth()->user()->hasRole('Kasir Tenant') ? array_intersect_key($p, array_flip(['price', 'cost'])) : []))->values();
        $rows = match ($kind) {
            'barang' => $products,'peringatan' => $low,
            'gudang' => $this->values($kind)->map(function ($r) use ($lots) {
                $r['stock'] = $lots->firstWhere('lot', $r['code'])?->warehouse ?? 0;

                return $r;
            }),
            'kasir' => User::with('roles')->get()->map(fn ($u) => $u->only(['id', 'name', 'phone', 'username', 'active', 'revision', 'tenant']) + ['role' => $u->roles->first()?->name]),
            'akses' => Role::with('permissions')->get()->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'permissions' => $r->permissions->pluck('name'), 'permission' => $r->permissions->count() || $r->name === 'Full Administrator' ? 'Ada' : 'Belum Ada']),
            'aset' => $lots->map(fn ($b) => (array) $b + array_intersect_key($products[$b->product], array_flip(['code', 'name', 'jenis']))),
            default => $this->values($kind)
        };
        if ($kind === 'promo' && auth()->user()->hasRole('Kasir Tenant')) {
            $rows = $rows->filter(fn ($r) => $products->has($r['barang']));
        }
        if ($kind === 'kasir') {
            $options['roles'] = Role::pluck('name');
        }
        $members = collect();
        if ($kind === 'nfc') {
            $members = $this->values('member')->keyBy('id');
            $options['member'] = $members->map(fn ($m) => ['id' => $m['id'], 'name' => $m['code'].' · '.$m['name']])->values();
        }
        if ($kind === 'member' && M::allowed('nfc')) {
            $cards = $this->values('nfc')->keyBy('member');
            $rows = $rows->map(fn ($m) => array_merge($m, ['tag' => $cards->get($m['id'])['code'] ?? null, 'balance' => $cards->get($m['id'])['balance'] ?? null]));
        }
        $rows = $rows->map(function ($row) use ($kind, $admin, $members) {
            if ($kind === 'nfc') {
                $row['hasPin'] = isset($row['pin']) ? 'Ada' : 'Tidak Ada';
                $person = $members->get($row['member'] ?? 0);
                $row['name'] = $person ? $person['code'].' · '.$person['name'] : 'Belum terhubung';
                unset($row['pin'],$row['nik']);
            }
            if (! $admin && ! M::allowed($kind, 'ubah') && in_array($kind, ['member', 'nfc'])) {
                foreach (['tag', 'phone', 'nik'] as $f) {
                    if (! empty($row[$f])) {
                        $row[$f] = '••••'.substr($row[$f], -3);
                    }
                }unset($row['address']);
            }
            if (auth()->user()->hasRole('Kasir Tenant')) {
                unset($row['cost'],$row['margin']);
            }

            return $row;
        })->values();
        $lots = $kind === 'barang' && (M::allowed('barang', 'mutasi') || M::allowed('barang', 'koreksi')) ? $lots : collect();
        $fields = M::FIELDS[$kind] ?? [];

        return view('master', compact('kind', 'fields', 'menu', 'options', 'actions', 'rows', 'lots', 'badge', 'admin'));
    }

    public function photo(int $id)
    {
        $this->guard('barang');
        $p = $this->products()->get($id);
        abort_unless(isset($p['photo']), 404);

        return Storage::response($p['photo']);
    }

    public function save(Request $request, string $kind)
    {
        $op = $request->input('op', 'save');
        $id = (int) $request->input('id');
        $action = match ($op) {
            'save' => $id ? 'ubah' : 'tambah','delete' => 'hapus','correct' => 'koreksi','move' => 'mutasi','import' => 'impor','image','toggle','permissions' => 'ubah',default => abort(404)
        };
        $this->guard($kind, $action);
        abort_if(in_array($kind, ['aset', 'peringatan']), 403);
        DB::transaction(function () use ($kind, $op, $id, $request) {
            DB::table('users')->orderBy('id')->lockForUpdate()->first();
            if ($kind === 'barang' && $op === 'correct') {
                $request->validate(['balance' => 'required|integer', 'previous' => 'required|numeric', 'stock' => 'required|numeric|decimal:0,3|between:0,999999999', 'reason' => 'required|string|max:255']);
                $b = DB::table('balances')->lockForUpdate()->find($request->balance);
                I::check($b && $b->product === $id && $b->shelf == $request->previous, 'Saldo berubah. Muat ulang.');
                DB::table('balances')->where('id', $b->id)->update(['shelf' => $request->stock]);
                I::event('koreksi rak', $id, ['lot' => $b->lot, 'before' => $b->shelf, 'after' => $request->stock, 'reason' => $request->reason]);

                return;
            }
            if ($kind === 'barang' && $op === 'move') {
                I::transfer($request->all());

                return;
            }
            if ($kind === 'barang' && $op === 'import') {
                $request->validate(['items' => 'required|array', 'items.*' => 'array', 'token' => 'required|uuid']);
                if (DB::table('events_pos')->where('token', $request->token)->exists()) {
                    return;
                }
                $items = collect($request->items);
                I::check($items->count() <= 99 || $items->every(fn ($r) => filled($r['code'] ?? null)), 'Maksimal 99 baris jika ada kode kosong');
                $seen = [];
                foreach ($items as $i => $item) {
                    try {
                        $item['code'] ??= strtoupper(Str::random(14));
                        $code = strtolower(trim($item['code']));
                        I::check(! isset($seen[$code]), 'Kode berulang');
                        $seen[$code] = true;
                        $prev = $this->records('barang')->where('identity', $code)->first();
                        $this->guard('barang', $prev ? 'ubah' : 'tambah');
                        if ($prev) {
                            $item['revision'] = $prev->revision;
                        }
                        $this->record('barang', $prev?->id ?? 0, $item, false, true);
                    } catch (ValidationException $e) {
                        I::check(false, 'Baris '.($i + 1).' · '.collect($e->errors())->flatten()->first());
                    }
                }
                I::event('impor', 0, ['count' => $items->count()], $request->token);

                return;
            }
            if ($kind === 'kasir') {
                $this->user($id, $op, $request);

                return;
            }
            if ($kind === 'akses') {
                $this->role($id, $op, $request);

                return;
            }
            if ($op === 'image' && $kind === 'barang') {
                $request->validate(['image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048']);
                $r = $this->records('barang')->find($id);
                abort_unless($r, 404);
                $d = json_decode($r->data, true);
                $old = $d['photo'] ?? null;
                $d['photo'] = $request->file('image')?->store('products');
                $this->records('barang')->where('id', $id)->update(['data' => json_encode($d), 'revision' => $r->revision + 1]);
                if ($old) {
                    DB::afterCommit(fn () => Storage::delete($old));
                }
                I::event('image', $id);

                return;
            }
            abort_unless(in_array($op, ['save', 'delete']), 403);
            $this->record($kind, $id, $request->all(), $op === 'delete');
        });

        return response()->json(['ok' => true]);
    }

    private function user(int $id, string $op, Request $r): void
    {
        $u = $id ? User::findOrFail($id) : new User;
        if ($id) {
            I::check($u->revision == $r->revision, 'Akun berubah. Muat ulang.');
            if ($u->hasRole('Full Administrator') && $u->active && ($op !== 'save' || $r->input('role') !== 'Full Administrator')) {
                I::check(User::role('Full Administrator')->where('active', true)->count() > 1, 'Admin aktif terakhir harus dipertahankan.');
            }
        }
        if ($op === 'toggle' || $op === 'delete') {
            I::check($id && $id !== auth()->id(), 'Tidak dapat menonaktifkan diri sendiri.');
            if ($op === 'delete') {
                I::check(! DB::table('events_pos')->where('actor', $id)->exists(), 'Akun memiliki histori. Gunakan Disable.');
                $u->delete();
                I::event('hapus akun', $id);

                return;
            }
            $u->active = ! $u->active;
        } else {
            abort_unless($op === 'save', 403);
            $v = $r->validate(['name' => 'required|string|max:120', 'phone' => 'nullable|string|max:30', 'username' => 'required|alpha_dash:ascii|max:80|unique:users,username,'.$id, 'role' => 'required|exists:roles,name', 'tenant' => 'required|in:Toko,Cabang', 'password' => ($id ? 'nullable' : 'required').'|string|min:8|max:100']);
            $u->name = $v['name'];
            $u->username = strtolower($v['username']);
            $u->phone = $v['phone'] ?? null;
            $u->tenant = $v['tenant'];
            $u->email = $u->username.'@toko.test';
            if ($r->filled('password')) {
                $u->password = $v['password'];
            }
        }
        $u->revision = ($u->revision ?? 0) + 1;
        $u->save();
        if ($op === 'save') {
            $u->syncRoles([$v['role']]);
        }
        I::event('akun '.$op, $u->id);
    }

    private function role(int $id, string $op, Request $r): void
    {
        $role = $id ? Role::findOrFail($id) : new Role;
        I::check(! in_array($role->name, ['Full Administrator', 'Kasir Tenant', 'Petugas Stok']) || ($op === 'permissions' && $role->name === 'Petugas Stok'), 'Level bawaan dilindungi.');
        if ($op === 'permissions') {
            $r->validate(['permissions' => 'array', 'permissions.*' => 'string|exists:permissions,name']);
            $permissions = collect($r->input('permissions', []));
            $role->syncPermissions($permissions->merge($permissions->map(fn ($p) => explode('.', $p)[0].'.lihat'))->unique()->all());
        } elseif ($op === 'delete') {
            I::check(! $role->users()->exists(), 'Level masih digunakan.');
            $role->delete();
        } else {
            abort_unless($op === 'save', 403);
            $r->validate(['name' => 'required|string|max:80|unique:roles,name,'.$id]);
            $role->name = $r->input('name');
            $role->guard_name = 'web';
            $role->save();
        }
        I::event('level '.$op, $role->id);
    }

    private function record(string $k, int $id, array $input, bool $delete, bool $import = false): void
    {
        $row = $id ? $this->records($k)->lockForUpdate()->find($id) : null;
        $old = $row ? json_decode($row->data, true) : [];
        if ($id) {
            abort_unless($row, 404);
            I::check($row->revision == ($input['revision'] ?? null), 'Data berubah. Muat ulang.');
            if ($k === 'catatan') {
                abort_unless(auth()->user()->hasRole('Full Administrator') || $row->owner === auth()->id(), 403);
            }
            if ($k === 'promo') {
                I::check(! ($old['used'] + $old['held'] + $old['cashier']), 'Promo sudah digunakan.');
            }
            if ($delete || ($k === 'sub' && $old['jenis'] != ($input['jenis'] ?? null))) {
                foreach (DB::table('records')->whereNot('id', $id)->get() as $other) {
                    $data = json_decode($other->data, true);
                    I::check(($data[$k] ?? null) != $id && ! ($k === 'jenis' && in_array($id, $data['groups'] ?? [])), 'Data masih dipakai oleh '.M::MENU[$other->kind]);
                }
            }
            if ($delete) {
                if ($k === 'gudang') {
                    I::check(false, 'Lot memiliki riwayat penerimaan. Gunakan koreksi.');
                }
                if ($k === 'barang') {
                    I::check(! DB::table('balances')->where('product', $id)->exists(), 'Barang memiliki riwayat stok. Nonaktifkan barang.');
                }
                if ($k === 'nfc') {
                    I::check(! DB::table('card_entries')->where('card_id', $id)->exists(), 'Ada riwayat transaksi. Nonaktifkan kartu.');
                    I::check(! $old['balance'], 'Kartu masih memiliki saldo.');
                }
                $this->records($k)->where('id', $id)->delete();
                I::event('hapus '.$k, $id);

                return;
            }
        }
        abort_if($delete, 422);
        $rules = [];
        $labels = [];
        foreach (M::FIELDS[$k] as $key => $spec) {
            [$label,$type,$required] = array_pad(explode('|', $spec), 3, null);
            $labels[$key] = $label;
            $rules[$key] = ($required ? 'required' : 'nullable').'|'.match ($type) {
                'money' => 'integer|min:0|max:999999999999','qty' => 'numeric|decimal:0,3|between:0,999999999','box' => 'integer|min:1','percent' => 'numeric|between:0,100','groups' => 'array','date' => 'date_format:Y-m-d'.($id ? '' : '|after_or_equal:today'),'datetime-local' => 'date_format:Y-m-d\TH:i','tel' => 'string|max:30',
                'member','jenis','sub','supplier','tipe','barang' => "integer|exists:records,id,kind,$type",
                default => isset(M::OPTIONS[$type]) ? 'in:'.implode(',', M::OPTIONS[$type]) : 'string|max:'.($type === 'textarea' ? 1000 : 150)
            };
        }
        if ($k === 'lantai') {
            $rules['groups.*'] = 'integer|exists:records,id,kind,jenis';
        }
        if ($k === 'nfc') {
            $rules['code'] = 'required|string|regex:/^[A-Za-z0-9_-]{1,64}$/';
            $rules['pin'] = (isset($old['pin']) ? 'nullable' : 'required').'|string|digits:6|confirmed';
            if (! empty($input['pin']) && isset($old['pin'])) {
                $rules['current_password'] = 'required|current_password';
            }
        }
        unset($rules['margin']);
        if ($k === 'gudang') {
            unset($rules['cost'],$rules['price']);
        }
        $d = validator($input, $rules, ['required' => ':attribute wajib diisi.', 'exists' => ':attribute tidak ditemukan.', 'between' => ':attribute di luar batas.'], $labels)->validate();
        if ($k === 'barang') {
            if (! empty($d['sub'])) {
                I::check(json_decode($this->records('sub')->find($d['sub'])->data)->jenis == $d['jenis'], 'Sub jenis tidak sesuai.', 'sub');
            }
            if ($old) {
                $d['photo'] = $old['photo'] ?? null;
                if ($d['tracked'] !== $old['tracked']) {
                    I::check(! DB::table('balances')->where('product', $id)->exists(), 'Status stok terkunci setelah mutasi.');
                }
            }
            if (! $old && $d['tracked'] === 'Nonstok') {
                I::check(! $d['stock'], 'Stok awal barang nonstok harus nol.');
            }
            unset($d['stock']);
        }
        if ($k === 'gudang') {
            $p = json_decode($this->records('barang')->find($d['barang'])->data, true);
            $d['cost'] = $p['cost'];
            $d['price'] = $p['price'];
        }
        if ($k === 'catatan') {
            $d['author'] = $old['author'] ?? auth()->user()->name;
        }
        if ($k === 'member') {
            $type = json_decode($this->records('tipe')->find($d['tipe'])->data, true);
            if (! isset($d['discount'])) {
                $d['discount'] = $type['discount'];
            }
            if ($d['discount'] != $type['discount']) {
                abort_unless(M::allowed('member', 'koreksi'), 403);
            }
            $d['code'] = $old['code'] ?? strtoupper(Str::random(10));
        }
        if ($k === 'nfc') {
            $d['member'] = (int) $d['member'];
            I::check(! $old || ($old['code'] === $d['code'] && (! isset($old['member']) || $old['member'] == $d['member'])), 'ID kartu dan pemilik tidak dapat diubah.');
            I::check(! $this->records('nfc')->whereNot('id', $id)->where('data->member', $d['member'])->exists(), 'Member sudah memiliki kartu.', 'member');
            $d['pin'] = ! empty($d['pin']) ? Hash::make($d['pin']) : ($old['pin'] ?? null);
            unset($d['pin_confirmation'],$d['current_password']);
            $d['balance'] = $old['balance'] ?? 0;
            $d['app'] = 'Toko';
        }
        if ($k === 'promo') {
            I::check(! $row || $d['until'] >= substr($row->created_at, 0, 10), 'Tanggal akhir sebelum mulai.');
            I::check($d['amount'] > 0, 'Jumlah bonus harus positif', 'amount');
            I::check(json_decode($this->records('barang')->find($d['barang'])->data)->status === 'Aktif', 'Barang harus aktif');
            $d += ['used' => 0, 'held' => 0, 'cashier' => 0];
        }
        $identity = Str::lower(Str::squish(match ($k) {
            'catatan' => (string) Str::uuid(),'sub' => $d['jenis'].'-'.$d['name'],'supplier' => $d['name'].'-'.($d['phone'] ?? ''),default => $d['code'] ?? $d['name']
        }));
        I::check(! $this->records($k)->whereNot('id', $id)->where('identity', $identity)->exists(), 'Kode atau nama sudah digunakan.', isset($d['code']) ? 'code' : 'name');
        $values = ['identity' => $identity, 'updated_at' => now(), 'data' => json_encode($d), 'revision' => ($row->revision ?? 0) + 1];
        if ($id) {
            $this->records($k)->where('id', $id)->update($values);
        } else {
            $id = DB::table('records')->insertGetId($values + ['kind' => $k, 'owner' => auth()->id(), 'created_at' => now()]);
        }
        if ($k === 'barang' && ! $old && $d['tracked'] === 'Stok' && $input['stock'] > 0) {
            DB::table('balances')->insert(['product' => $id, 'lot' => 'AWAL-'.$id, 'shelf' => $input['stock'], 'cost' => $d['cost'], 'price' => $d['price']]);
        }
        if ($k === 'gudang') {
            I::receive($id, $d, $old);
        }
        I::event(($old ? 'ubah ' : 'tambah ').$k, $id, ['fields' => array_keys(array_diff_key($d, array_flip(['pin', 'nik', 'tag']))), 'initial' => $old ? null : ($input['stock'] ?? 0)]);
    }
}
