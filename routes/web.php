<?php

use App\Http\Controllers\OficioController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('oficios.index'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('oficios.index'))->name('dashboard');

    Route::prefix('oficios')->name('oficios.')->group(function () {
        Route::get('/', [OficioController::class, 'index'])->name('index');
        Route::get('nuevo', [OficioController::class, 'create'])->name('create');
        Route::post('/', [OficioController::class, 'store'])->name('store');
        Route::get('{oficio}', [OficioController::class, 'show'])->whereNumber('oficio')->name('show');
        Route::put('{oficio}/estado', [OficioController::class, 'estado'])->whereNumber('oficio')->name('estado');
        Route::get('{oficio}/adjunto', [OficioController::class, 'descargar'])->whereNumber('oficio')->name('descargar');
        Route::delete('{oficio}', [OficioController::class, 'destroy'])->whereNumber('oficio')->name('destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
