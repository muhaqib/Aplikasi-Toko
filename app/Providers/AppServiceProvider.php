<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app('translator')->addLines([
            'auth.failed' => 'Username atau password tidak cocok, atau akun tidak aktif. Periksa kembali akun lokal Anda.',
            'auth.throttle' => 'Terlalu banyak percobaan. Coba lagi dalam :seconds detik.',
        ], app()->getLocale());
        foreach ([Login::class => 'Login', Logout::class => 'Logout'] as $event => $action) {
            Event::listen($event, function ($event) use ($action) {
                if ($event->user) {
                    DB::table('events_pos')->insert(['actor' => $event->user->id, 'action' => $action, 'subject' => $event->user->id, 'details' => '{}', 'created_at' => now()]);
                }
            });
        }
        Fortify::loginView(fn () => view('login'));
        Fortify::authenticateUsing(function ($r) {
            $user = User::where('username', $r->username)->where('active', true)->first();

            return $user && Hash::check($r->password, $user->password) ? $user : null;
        });
    }
}
