<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VideoController;


Route::get('/', function () {
    return view('welcome'); // Asegúrate que tu archivo se llame welcome.blade.php
});
Route::post('/download', [VideoController::class, 'download'])->name('video.download');
Route::get('/download/status/{id}', [VideoController::class, 'status'])->name('video.status');

//nueva ruta para convertir
Route::post('/convert',             [App\Http\Controllers\ConvertController::class, 'convert']);
Route::get('/convert/status/{id}',  [App\Http\Controllers\ConvertController::class, 'status']);