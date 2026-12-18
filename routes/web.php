<?php

use App\Http\Controllers\MasterController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\RegisterCartController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TradeController;
use App\Http\Controllers\WalletController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::post('/pengaturan/struk', [SettingsController::class, 'store']);
    Route::post('/pengaturan/backup', [SettingsController::class, 'backup'])->middleware('throttle:3,1');
    Route::post('/akun/password', [SettingsController::class, 'password'])->middleware('throttle:5,1');
    Route::get('/', \App\Http\Controllers\DashboardController::class);
    Route::get('/master/{kind}', [MasterController::class, 'index'])->name('master');
    Route::post('/master/{kind}', [MasterController::class, 'save'])->middleware('throttle:90,1');
    Route::get('/{area}/{section}', [OperationsController::class, 'index'])->whereIn('area', ['grafik', 'karyawan', 'biaya', 'pengaturan', 'histori', 'aktiva']);
    Route::post('/{area}/{kind}', [OperationsController::class, 'save'])->whereIn('area', ['karyawan', 'biaya', 'aktiva'])->middleware('throttle:90,1');
    Route::post('/kartu', WalletController::class)->middleware('throttle:60,1');
    Route::get('/{area}/{kind}', [TradeController::class, 'index'])->whereIn('area', ['transaksi', 'laporan']);
    Route::post('/kartu-kasir', [TradeController::class, 'lookup'])->middleware('throttle:30,1');
    Route::post('/keranjang', RegisterCartController::class)->middleware('throttle:180,1');
    Route::post('/transaksi/{kind}', [TradeController::class, 'save'])->middleware('throttle:90,1');
    Route::get('/foto/{id}', [MasterController::class, 'photo']);
});
