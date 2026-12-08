<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpnameController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\ShoppingListController;
use App\Http\Controllers\StockCardController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'show'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Di luar grup guest supaya penguji bisa langsung ganti peran walau sedang login.
Route::post('/masuk/demo/{role}', [AuthController::class, 'demo'])->name('login.demo')->middleware('throttle:20,1');

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/barang', [ItemController::class, 'index'])->name('items.index');
    Route::get('/barang/baru', [ItemController::class, 'create'])->name('items.create');
    Route::get('/barang/saran', [ItemController::class, 'suggest'])->name('items.suggest');
    Route::post('/barang', [ItemController::class, 'store'])->name('items.store');
    Route::get('/barang/{item}', [ItemController::class, 'show'])->name('items.show');
    Route::get('/barang/{item}/ubah', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/barang/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('/barang/{item}', [ItemController::class, 'destroy'])->name('items.destroy')->middleware('can:admin');
    Route::post('/barang/{item}/catat', [MovementController::class, 'store'])->name('movements.store');
    Route::get('/barang/{item}/label', [LabelController::class, 'show'])->name('labels.show');
    Route::get('/barang/{item}/kartu-stok', StockCardController::class)->name('items.stock-card');

    Route::get('/label', [LabelController::class, 'sheet'])->name('labels.sheet');
    Route::get('/qr/{item}.svg', [LabelController::class, 'qr'])->name('labels.qr');
    Route::get('/foto/{path}', PhotoController::class)->where('path', '[A-Za-z0-9/_.-]+')->name('photo');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/stream', [NotificationController::class, 'stream'])->name('notifications.stream');

    Route::get('/scan', [ScanController::class, 'show'])->name('scan');
    Route::get('/scan/cari', [ScanController::class, 'find'])->name('scan.find');

    Route::get('/ruangan', [LocationController::class, 'index'])->name('locations.index');
    Route::get('/ruangan/{location}', [LocationController::class, 'show'])->name('locations.show');
    Route::get('/ruangan/{location}/cek', [OpnameController::class, 'create'])->name('opname.create');
    Route::post('/ruangan/{location}/cek', [OpnameController::class, 'store'])->name('opname.store');

    Route::get('/belanja', ShoppingListController::class)->name('shopping');
    Route::get('/mutasi', [MovementController::class, 'index'])->name('movements.index');
    Route::get('/mutasi/baru', [MovementController::class, 'create'])->name('movements.create');
    Route::post('/mutasi', [MovementController::class, 'storeFromForm'])->name('movements.store-form');
    Route::get('/scan/kode', [ScanController::class, 'lookup'])->name('scan.lookup');

    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/barang.csv', [ReportController::class, 'items'])->name('reports.items');
    Route::get('/laporan/riwayat.csv', [ReportController::class, 'movements'])->name('reports.movements');
    Route::get('/laporan/template-impor.csv', [ReportController::class, 'template'])->name('reports.template');
    Route::post('/laporan/impor', [ReportController::class, 'import'])->name('reports.import');

    Route::get('/lainnya', [MasterDataController::class, 'index'])->name('more');

    Route::middleware('can:admin')->group(function () {
        Route::post('/ruangan', [MasterDataController::class, 'storeLocation'])->name('locations.store');
        Route::post('/kategori', [MasterDataController::class, 'storeCategory'])->name('categories.store');
        Route::get('/petugas', [UserController::class, 'index'])->name('users.index');
        Route::post('/petugas', [UserController::class, 'store'])->name('users.store');
        Route::delete('/petugas/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
