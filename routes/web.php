<?php

use App\Http\Controllers\ArrangementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MasterDataController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [ArrangementController::class, 'index'])->name('arrangement');

    Route::prefix('arrangement')->group(function () {
        Route::get('/state', [ArrangementController::class, 'state']);
        Route::post('/lock', [ArrangementController::class, 'acquire']);
        Route::delete('/lock', [ArrangementController::class, 'discard']);
        Route::post('/lock/force-release', [ArrangementController::class, 'forceRelease']);
        Route::put('/drafts/{karyawan:kode}', [ArrangementController::class, 'saveDraft']);
        Route::delete('/drafts/{karyawan:kode}', [ArrangementController::class, 'removeDraft']);
        Route::post('/apply', [ArrangementController::class, 'apply']);
    });

    // Master data: butuh akses master.manage
    Route::prefix('master')->name('master.')->middleware('can:master.manage')->group(function () {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');
        Route::post('/karyawan', [MasterDataController::class, 'storeKaryawan'])->name('karyawan.store');
        Route::post('/karyawan/import', [MasterDataController::class, 'importKaryawan'])->name('karyawan.import');
        Route::put('/karyawan/{id}', [MasterDataController::class, 'updateKaryawan'])->name('karyawan.update')->whereNumber('id');
        Route::post('/site', [MasterDataController::class, 'storeSite'])->name('site.store');
        Route::put('/site/{site}', [MasterDataController::class, 'updateSite'])->name('site.update');
        Route::delete('/site/{site}', [MasterDataController::class, 'destroySite'])->name('site.destroy');
        Route::post('/users', [MasterDataController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{id}', [MasterDataController::class, 'updateUser'])->name('users.update')->whereNumber('id');
    });
});
