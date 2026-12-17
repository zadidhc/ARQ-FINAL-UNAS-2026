<?php

use App\Http\Controllers\TrasladoController;
use Illuminate\Support\Facades\Route;

// Rutas de traslados (archivo propio, no editar web.php)
Route::middleware('auth')->group(function () {
    Route::get('/traslados', [TrasladoController::class, 'index'])->name('traslados.index');
    Route::get('/traslados/cuenta', [TrasladoController::class, 'consultarCuenta'])->name('traslados.cuenta');
    Route::post('/traslados', [TrasladoController::class, 'store'])->name('traslados.store');
});
