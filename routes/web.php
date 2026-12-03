<?php

use App\Http\Controllers\AvisoController;
use App\Http\Controllers\OficioController;
use App\Http\Controllers\OficioTurnoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TemayinChatController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('oficios.index'));

Route::middleware('auth')->group(function () {
    // Aviso de sesión por vencer (accesibilidad): cualquier petición la renueva; esta no hace nada más.
    Route::get('/sesion/viva', fn (Request $request) => response()->noContent(
        hash_equals((string) $request->session()->token(), (string) $request->header('X-CSRF-TOKEN')) ? 204 : 409,
    ))->name('sesion.viva');

    Route::get('/dashboard', fn () => redirect()->route('oficios.index'))->name('dashboard');

    // Pregunta del widget de Temayin a Temayin IA (servidor a servidor, con la clave de IA de la propia persona).
    Route::post('/temayin/chat', TemayinChatController::class)->middleware('throttle:temayin-chat')->name('temayin.chat');

    Route::prefix('oficios')->name('oficios.')->group(function () {
        Route::get('/', [OficioController::class, 'index'])->name('index');
        Route::get('nuevo', [OficioController::class, 'create'])->name('create');
        Route::post('/', [OficioController::class, 'store'])->name('store');
        Route::get('{oficio}', [OficioController::class, 'show'])->whereNumber('oficio')->name('show');
        Route::put('{oficio}/estado', [OficioController::class, 'estado'])->whereNumber('oficio')->name('estado');
        Route::get('{oficio}/adjunto', [OficioController::class, 'descargar'])->whereNumber('oficio')->name('descargar');
        Route::delete('{oficio}', [OficioController::class, 'destroy'])->whereNumber('oficio')->name('destroy');
        Route::post('{oficio}/turnos', [OficioTurnoController::class, 'store'])->whereNumber('oficio')->name('turnos.store');
        Route::post('{oficio}/turnos/{turno}/atender', [OficioTurnoController::class, 'atender'])
            ->whereNumber(['oficio', 'turno'])->name('turnos.atender');
    });

    Route::prefix('avisos')->name('avisos.')->group(function () {
        Route::get('/', [AvisoController::class, 'index'])->name('index');
        Route::post('leer-todos', [AvisoController::class, 'leerTodos'])->name('leer-todos');
        Route::get('{aviso}', [AvisoController::class, 'abrir'])->name('abrir');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
