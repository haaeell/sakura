<?php

use App\Http\Controllers\Clinic;
use Illuminate\Support\Facades\Route;

Route::controller(Clinic::class)->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', 'login')->middleware('throttle:8,1');
    Route::middleware('auth')->group(function () {
        Route::post('/logout', 'logout');
        Route::get('/', 'index');
        Route::get('/laporan', \App\Http\Controllers\ReportController::class)->name('reports');
        Route::get('/daftar', 'register');
        Route::post('/daftar', 'store');
        Route::get('/master', 'master');
        Route::post('/master/{id}/rujukan', 'verifyReference')->whereNumber('id');
        Route::post('/master', 'saveMaster');
        Route::post('/users', 'user');
        Route::get('/kunjungan/{id}', 'show');
        Route::post('/tugas/{id}', 'save');
        Route::get('/foto/{id}', 'photo');
    });
});
