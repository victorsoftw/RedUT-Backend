<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/legal/terminos', 'legal.terminos');
Route::view('/legal/privacidad', 'legal.privacidad');
Route::view('/legal/cookies', 'legal.cookies');

// Archivos subidos por usuarios (fotos, imágenes de publicaciones, PDFs de eventos).
// La lógica y la validación de rutas están en MediaController.
Route::get('/media/file', [\App\Http\Controllers\MediaController::class, 'show']);
Route::get('/media/{path}', [\App\Http\Controllers\MediaController::class, 'showPath'])->where('path', '.*');
