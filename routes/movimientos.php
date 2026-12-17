<?php

use App\Http\Controllers\MovimientoController;
use Illuminate\Support\Facades\Route;

// Abi agregará el middleware de rol (ADMIN) cuando integre la autenticación legacy.
Route::middleware('auth')->group(function () {
    Route::get('movimientos', [MovimientoController::class, 'index'])->name('movimientos.index');
    Route::post('movimientos', [MovimientoController::class, 'store'])->name('movimientos.store');
    Route::get('productos/buscar', [MovimientoController::class, 'buscar'])->name('productos.buscar');
});