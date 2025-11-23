<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/legal/terminos', 'legal.terminos');
Route::view('/legal/privacidad', 'legal.privacidad');
Route::view('/legal/cookies', 'legal.cookies');
