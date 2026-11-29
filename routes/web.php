<?php

use App\Http\Controllers\AdminCategoriaController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminPedidoController;
use App\Http\Controllers\AdminProductoController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ResenaWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/{producto}', [MenuController::class, 'show'])->name('menu.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/registro', [RegisterController::class, 'create'])->name('register');
    Route::post('/registro', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/carrito', [CarritoController::class, 'index'])->name('cart.index');
    Route::post('/carrito', [CarritoController::class, 'store'])->name('cart.store');
    Route::patch('/carrito/{item}', [CarritoController::class, 'update'])->name('cart.update');
    Route::delete('/carrito/{item}', [CarritoController::class, 'destroy'])->name('cart.destroy');

    Route::get('/checkout', [PedidoController::class, 'checkout'])->name('checkout');
    Route::post('/checkout', [PedidoController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/pedidos', [PedidoController::class, 'index'])->name('orders.index');
    Route::get('/pedidos/{pedido}', [PedidoController::class, 'show'])->name('orders.show');

    Route::get('/perfil', [PerfilController::class, 'show'])->name('profile.show');
    Route::patch('/perfil', [PerfilController::class, 'update'])->name('profile.update');
    Route::post('/menu/{producto}/resenas', [ResenaWebController::class, 'store'])->name('reviews.store');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');

        Route::get('/productos', [AdminProductoController::class, 'index'])->name('products.index');
        Route::post('/productos', [AdminProductoController::class, 'store'])->name('products.store');
        Route::patch('/productos/{producto}', [AdminProductoController::class, 'update'])->name('products.update');
        Route::delete('/productos/{producto}', [AdminProductoController::class, 'destroy'])->name('products.destroy');

        Route::get('/categorias', [AdminCategoriaController::class, 'index'])->name('categories.index');
        Route::post('/categorias', [AdminCategoriaController::class, 'store'])->name('categories.store');
        Route::patch('/categorias/{categoria}', [AdminCategoriaController::class, 'update'])->name('categories.update');
        Route::delete('/categorias/{categoria}', [AdminCategoriaController::class, 'destroy'])->name('categories.destroy');

        Route::get('/pedidos', [AdminPedidoController::class, 'index'])->name('orders.index');
        Route::patch('/pedidos/{pedido}', [AdminPedidoController::class, 'update'])->name('orders.update');
    });
