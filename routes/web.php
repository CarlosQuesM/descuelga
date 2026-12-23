<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\EstadoController;
use Illuminate\Support\Facades\Route;

// Fuera del grupo "web": no abre sesión ni crea cookies.
Route::get('/estado', EstadoController::class)->withoutMiddleware('web')->name('estado');

Route::middleware('guest')->group(function () {
    // Laravel busca el nombre "login" para redirigir a quien no ha entrado.
    Route::get('/entrar', [AccesoController::class, 'mostrar'])->name('login');
    Route::post('/entrar', [AccesoController::class, 'entrar'])->name('entrar');
});

Route::middleware('auth')->group(function () {
    Route::view('/', 'inicio')->name('inicio');
    Route::post('/salir', [AccesoController::class, 'salir'])->name('salir');
});
