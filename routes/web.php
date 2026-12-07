<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\MesaController;
use App\Http\Controllers\Admin\PedidoAdminController;
use App\Http\Controllers\Admin\ProductoController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CocinaController;
use App\Http\Controllers\LlamadorController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PedidoController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('cliente.index'));
Route::post('/idioma', [LocaleController::class, 'update'])->name('locale.switch');

// Autenticación para personal (sin registro público)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Perfil Cliente (público y por QR de mesa)
Route::get('/cliente', [ClienteController::class, 'index'])->name('cliente.index');
Route::get('/mesa/{codigo_qr}', [ClienteController::class, 'mesa'])->name('cliente.mesa');
Route::get('/cliente/mis-pedidos', [ClienteController::class, 'misPedidos'])->name('cliente.mis_pedidos');
Route::post('/pedidos', [PedidoController::class, 'store'])->name('pedidos.store');

// Perfil Llamador (pantalla pública de turnos)
Route::get('/llamador', [LlamadorController::class, 'index'])->name('llamador.index');
Route::get('/llamador/listos', [LlamadorController::class, 'listos'])->name('llamador.listos');

// Perfil Cocina (requiere rol cocina o admin)
Route::middleware(['auth', 'role:cocina,admin'])->group(function () {
    Route::get('/cocina', [CocinaController::class, 'index'])->name('cocina.index');
    Route::get('/cocina/pedidos', [CocinaController::class, 'pedidos'])->name('cocina.pedidos');
    Route::patch('/pedidos/{pedido}/estado', [PedidoController::class, 'cambiarEstado'])
        ->name('pedidos.estado');
});

// Perfil Administrador (requiere rol admin)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Categorías
        Route::get('/categorias', [CategoriaController::class, 'index'])->name('categorias.index');
        Route::post('/categorias', [CategoriaController::class, 'store'])->name('categorias.store');
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update');
        Route::patch('/categorias/{categoria}/toggle', [CategoriaController::class, 'toggle'])->name('categorias.toggle');

        // Productos
        Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
        Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
        Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
        Route::patch('/productos/{producto}/toggle', [ProductoController::class, 'toggle'])->name('productos.toggle');

        // Mesas y códigos QR
        Route::get('/mesas', [MesaController::class, 'index'])->name('mesas.index');
        Route::post('/mesas', [MesaController::class, 'store'])->name('mesas.store');
        Route::get('/mesas/imprimir', [MesaController::class, 'imprimir'])->name('mesas.imprimir');
        Route::put('/mesas/{mesa}', [MesaController::class, 'update'])->name('mesas.update');
        Route::patch('/mesas/{mesa}/toggle', [MesaController::class, 'toggle'])->name('mesas.toggle');
        Route::get('/mesas/{mesa}/qr', [MesaController::class, 'descargarQr'])->name('mesas.qr');

        // Pedidos
        Route::get('/pedidos', [PedidoAdminController::class, 'index'])->name('pedidos.index');
        Route::get('/pedidos/{pedido}', [PedidoAdminController::class, 'show'])->name('pedidos.show');
        Route::patch('/pedidos/{pedido}/estado', [PedidoAdminController::class, 'cambiarEstado'])->name('pedidos.estado');

        // Usuarios y roles
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    });
