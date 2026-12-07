<?php

use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\MesaController;
use App\Http\Controllers\Api\PedidoController;
use Illuminate\Support\Facades\Route;

// Públicos
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/categorias', [CategoriaController::class, 'index']);
    Route::get('/mesas', [MesaController::class, 'index']);
    Route::get('/pedidos/rastreo/{token}', [PedidoController::class, 'rastreo']);
});

// Admin (requiere Sanctum): activar cuando se instale
// Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
//     Route::get('/pedidos', [PedidoController::class, 'index']);
//     Route::get('/pedidos/{id}', [PedidoController::class, 'show'])->whereNumber('id');
// });
