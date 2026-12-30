<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\AnotacionController;
use App\Http\Controllers\AsistenteController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\ExpedienteController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\LecturaController;
use App\Http\Controllers\LlamadaController;
use App\Http\Controllers\PendienteController;
use App\Http\Controllers\PreguntaController;
use App\Http\Controllers\ResumenController;
use Illuminate\Support\Facades\Route;

// Fuera del grupo "web": no abre sesión ni crea cookies.
Route::get('/estado', EstadoController::class)->withoutMiddleware('web')->name('estado');

// El resumen que abre el cliente con su enlace. Tampoco abre sesión ni crea cookies: solo se mira.
Route::get('/asunto/{clave}', [ResumenController::class, 'show'])->where('clave', '[A-Za-z0-9]{40}')->withoutMiddleware('web')->name('asunto');

Route::middleware('guest')->group(function () {
    // Laravel busca el nombre "login" para redirigir a quien no ha entrado.
    Route::get('/entrar', [AccesoController::class, 'mostrar'])->name('login');
    Route::post('/entrar', [AccesoController::class, 'entrar'])->name('entrar');
});

// Un número de ficha solo lleva cifras: cualquier otra cosa es un 404 y no llega a la base de datos.
Route::pattern('cliente', '[0-9]{1,9}');
Route::pattern('expediente', '[0-9]{1,9}');
Route::pattern('documento', '[0-9]{1,9}');
Route::pattern('pendiente', '[0-9]{1,9}');

Route::middleware('auth')->group(function () {
    Route::get('/', InicioController::class)->name('inicio');
    Route::post('/salir', [AccesoController::class, 'salir'])->name('salir');

    Route::get('/asistente', [AsistenteController::class, 'show'])->name('asistente.show');
    Route::post('/asistente', [AsistenteController::class, 'store'])->name('asistente.store');
    Route::post('/asistente/confirmar', [AsistenteController::class, 'confirmar'])->name('asistente.confirmar');
    Route::delete('/asistente', [AsistenteController::class, 'destroy'])->name('asistente.destroy');

    Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/nuevo', [ClienteController::class, 'create'])->name('clientes.create');
    Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
    Route::get('/clientes/{cliente}/editar', [ClienteController::class, 'edit'])->name('clientes.edit');
    Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
    Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');
    Route::post('/clientes/{cliente}/archivos', [DocumentoController::class, 'guardarEnCliente'])->name('clientes.archivos');
    Route::get('/clientes/{cliente}/llamada', [LlamadaController::class, 'descolgar'])->name('clientes.llamada');
    Route::post('/clientes/{cliente}/llamada', [LlamadaController::class, 'colgar'])->name('clientes.colgar');

    // Un expediente siempre se abre desde la ficha de su cliente.
    Route::get('/clientes/{cliente}/expedientes/nuevo', [ExpedienteController::class, 'create'])->name('expedientes.create');
    Route::post('/clientes/{cliente}/expedientes', [ExpedienteController::class, 'store'])->name('expedientes.store');
    Route::get('/expedientes', [ExpedienteController::class, 'index'])->name('expedientes.index');
    Route::get('/expedientes/{expediente}', [ExpedienteController::class, 'show'])->name('expedientes.show');
    Route::get('/expedientes/{expediente}/editar', [ExpedienteController::class, 'edit'])->name('expedientes.edit');
    Route::put('/expedientes/{expediente}', [ExpedienteController::class, 'update'])->name('expedientes.update');
    Route::post('/expedientes/{expediente}/anotaciones', [AnotacionController::class, 'store'])->name('expedientes.anotaciones');
    Route::post('/expedientes/{expediente}/pendientes', [PendienteController::class, 'store'])->name('expedientes.pendientes');
    Route::post('/expedientes/{expediente}/archivos', [DocumentoController::class, 'guardarEnExpediente'])->name('expedientes.archivos');
    Route::get('/expedientes/{expediente}/como-cliente', [ResumenController::class, 'previa'])->name('expedientes.previa');
    Route::post('/expedientes/{expediente}/enlace', [ResumenController::class, 'store'])->name('expedientes.enlace');
    Route::delete('/expedientes/{expediente}/enlace', [ResumenController::class, 'destroy'])->name('expedientes.anular');

    Route::get('/pendientes/{pendiente}/editar', [PendienteController::class, 'edit'])->name('pendientes.edit');
    Route::put('/pendientes/{pendiente}', [PendienteController::class, 'update'])->name('pendientes.update');
    Route::delete('/pendientes/{pendiente}', [PendienteController::class, 'destroy'])->name('pendientes.destroy');
    Route::post('/pendientes/{pendiente}/hecho', [PendienteController::class, 'hecho'])->name('pendientes.hecho');
    Route::delete('/pendientes/{pendiente}/hecho', [PendienteController::class, 'reabrir'])->name('pendientes.reabrir');

    Route::get('/archivos', [DocumentoController::class, 'index'])->name('documentos.index');
    Route::get('/archivos/{documento}', [DocumentoController::class, 'show'])->name('documentos.show');
    Route::delete('/archivos/{documento}', [DocumentoController::class, 'destroy'])->name('documentos.destroy');
    Route::post('/archivos/{documento}/revisado', [DocumentoController::class, 'revisado'])->name('documentos.revisado');
    Route::post('/archivos/{documento}/lectura', [LecturaController::class, 'store'])->name('documentos.leer');
    Route::get('/archivos/{documento}/lectura', [LecturaController::class, 'show'])->name('documentos.lectura');
    Route::post('/archivos/{documento}/lectura/confirmar', [LecturaController::class, 'confirmar'])->name('documentos.confirmar');
    Route::post('/archivos/{documento}/preguntas', PreguntaController::class)->name('documentos.preguntar');
});
