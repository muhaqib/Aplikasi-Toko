<?php

namespace App\Http\Controllers;

use App\Inventory;
use App\TradeCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public static function receipt(): array
    {
        return json_decode(DB::table('receipt_settings')->where('id', 1)->value('data') ?? '{}', true) + ['logo' => null, 'name' => config('app.name'), 'address' => '', 'phone' => '', 'info' => '', 'footer' => 'Terima kasih', 'paper' => '80'];
    }

    public function page(Request $request, array $context): View
    {
        $kind = $context['kind'];
        $rows = [];
        $months = [];
        $month = today()->format('Y-m');
        if ($kind === 'log') {
            $month = $request->validate(['month' => 'sometimes|date_format:Y-m'])['month'] ?? $month;
            $months = DB::table('events_pos')->selectRaw('distinct substr(created_at,1,7) as period')->orderByDesc('period')->pluck('period')->prepend(today()->format('Y-m'))->unique()->values();
            $rows = DB::table('events_pos as e')->leftJoin('users as u', 'e.actor', '=', 'u.id')->whereBetween('e.created_at', [$month.'-01 00:00:00', date('Y-m-t', strtotime($month.'-01')).' 23:59:59'])->orderByDesc('e.id')->get(['e.created_at', 'e.action', 'e.subject', 'e.details', 'u.name'])->map(function ($e) {
                $a = $e->action;
                $d = json_decode($e->details, true);
                $type = match (true) {
                    in_array($a, ['Login', 'Logout']) => $a,
                    str_starts_with($a, 'transaksi ') => 'Transaksi',
                    str_starts_with($a, 'aktiva ') || str_starts_with($a, 'susut ') => 'Aktiva Tetap',
                    str_starts_with($a, 'biaya ') || str_starts_with($a, 'jenis ') => 'Biaya',
                    in_array($a, ['Ubah struk', 'Backup database', 'Ganti password']) => 'Pengaturan',
                    in_array(Str::before($a, ' '), ['pegawai', 'kasbon', 'absensi', 'jabatan', 'akun', 'gaji']) => 'Karyawan',
                    default => 'Master Data'
                };
                $text = in_array($a, ['Login', 'Logout']) ? $a.' sukses' : ucfirst(strtr($a, [' save' => ' disimpan', ' delete' => ' dihapus', ' pay' => ' dibayar', ' schedule' => ' dijadwalkan'])).' '.($d['number'] ?? ($e->subject ? '#'.$e->subject : ''));

                return ['time' => $e->created_at, 'type' => $type, 'text' => $text, 'user' => $e->name ?? '—'];
            });
        } elseif (in_array($kind, ['member', 'pricetag', 'barcode'])) {
            $tenant = auth()->user()->hasRole('Kasir Tenant');
            $rows = DB::table('records')->where('kind', $kind === 'member' ? 'member' : 'barang')->orderBy('id')->get(['data'])->map(fn ($r) => json_decode($r->data, true))->filter(fn ($r) => $kind === 'member' || ! $tenant || $r['tenant'] === auth()->user()->tenant)->map(fn ($r) => ['name' => $r['name'], 'code' => (string) $r['code'], 'price' => $r['price'] ?? 0])->values();
        }
        $cfg = compact('rows', 'months', 'month', 'kind') + ['receipt' => self::receipt(), 'csrf' => csrf_token()];

        return view('settings', $context + compact('cfg'));
    }

    public function store(Request $request)
    {
        abort_unless(TradeCatalog::can('pengaturan', 'struk') && TradeCatalog::can('pengaturan', 'struk', 'ubah'), 403);
        $fields = $request->validate(['name' => 'required|string|max:120', 'address' => 'nullable|string|max:240', 'info' => 'nullable|string|max:160', 'phone' => 'nullable|string|max:40', 'footer' => 'nullable|string|max:1000', 'paper' => 'required|in:58,80,A4',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:256|dimensions:max_width=2048,max_height=2048',
            'remove_logo' => 'sometimes|boolean',
        ], ['logo.*' => 'Gunakan logo PNG atau JPG maksimal 256 KB dan 2048 × 2048 piksel.']);
        $logo = $request->file('logo');
        unset($fields['remove_logo']);
        $fields['logo'] = $logo
            ? 'data:'.$logo->getMimeType().';base64,'.base64_encode($logo->get())
            : ($request->boolean('remove_logo') ? null : self::receipt()['logo']);
        DB::transaction(function () use ($fields): void {
            DB::table('receipt_settings')->updateOrInsert(['id' => 1], ['data' => json_encode($fields)]);
            Inventory::event('Ubah struk', 1);
        });

        return response()->json(['message' => 'Tampilan struk berhasil disimpan.']);
    }

    public function password(Request $request)
    {
        $v = $request->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|max:72|confirmed|different:current_password'], ['current_password.current_password' => 'Password saat ini salah.', 'password.confirmed' => 'Konfirmasi password tidak sesuai.', 'password.min' => 'Gunakan minimal 8 karakter.', 'password.different' => 'Password baru harus berbeda.']);
        $user = $request->user();
        DB::transaction(function () use ($user, $v) {
            $changed = DB::table('users')->where('id', $user->id)->where('revision', $user->revision)->update(['password' => Hash::make($v['password']), 'remember_token' => Str::random(60), 'revision' => $user->revision + 1, 'updated_at' => now()]);
            abort_unless($changed, 409);
            Inventory::event('Ganti password', $user->id);
        });
        $request->session()->migrate(true);
        $request->session()->put('account_revision', $user->refresh()->revision);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    public function backup(Request $request)
    {
        abort_unless($request->user()->hasRole('Full Administrator'), 403);
        $request->validate(['current_password' => 'required|current_password'], ['current_password.current_password' => 'Password saat ini salah.']);
        $db = DB::connection()->getConfig();
        Inventory::check($db['driver'] === 'mysql', 'Backup SQL memerlukan koneksi MySQL.');
        $args = ['mysqldump', '--no-defaults', '--single-transaction', '--quick', '--no-tablespaces', '--hex-blob', '--set-gtid-purged=OFF', '--user='.$db['username'], '--host='.$db['host'], '--port='.$db['port']];
        if (! empty($db['unix_socket'])) {
            $args[] = '--socket='.$db['unix_socket'];
        }
        $args[] = $db['database'];
        $file = tmpfile();
        $process = proc_open($args, [0 => ['pipe', 'r'], 1 => $file, 2 => ['file', '/dev/null', 'w']], $pipes, null, ['PATH' => getenv('PATH') ?: '/usr/bin:/opt/homebrew/bin', 'MYSQL_PWD' => $db['password'] ?? '']);
        Inventory::check(is_resource($process), 'mysqldump tidak tersedia.');
        fclose($pipes[0]);
        Inventory::check(proc_close($process) === 0 && fstat($file)['size'] > 0, 'Gagal membuat backup. Periksa mysqldump dan akses database.');
        rewind($file);
        Inventory::event('Backup database', 0);

        return response()->streamDownload(function () use ($file) {
            fpassthru($file);
            fclose($file);
        }, 'toko-'.now()->format('Ymd-His').'.sql', ['Content-Type' => 'application/sql', 'Cache-Control' => 'private, no-store']);
    }
}
