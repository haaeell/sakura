<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\Clinic;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::view('/login', 'login')->name('login');
Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:8,1');
Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::get('/session/status', [SessionController::class, 'status']);
    Route::post('/logout', [SessionController::class, 'logout']);
    Route::view('/password', 'password');
    Route::post('/password', [SessionController::class, 'password'])->middleware('throttle:8,1');
    Route::get('/laporan', ReportController::class)->can('reports.view')->name('reports');
    Route::controller(Clinic::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/daftar', 'register')->can('registrations.view');
        Route::post('/daftar', 'store')->can('registrations.create');
        Route::get('/master', 'master');
        Route::post('/master/{id}/rujukan', 'verifyReference')->whereNumber('id')->can('examinations.verify');
        Route::post('/master', 'saveMaster');
        Route::get('/kunjungan/{id}', 'show')->can('patients.view');
        Route::get('/kunjungan/{id}/barcode-lab', 'labBarcode')->whereNumber('id')->can('laboratory.view');
        Route::get('/sampel/{id}', 'sample')->whereNumber('id')->can('laboratory.view');
        Route::post('/sampel/{id}/wadah', 'addSampleContainer')->whereNumber('id')->can('laboratory.create');
        Route::get('/scan-lab', 'scanLab')->can('laboratory.view');
        Route::get('/scan-lab/cari', 'scanLabFind')->can('laboratory.view');
        Route::post('/tugas/{id}', 'save')->can('patients.view');
        Route::get('/foto/{id}', 'photo')->can('radiology.view');
    });
    Route::controller(AccessController::class)->group(function () {
        Route::get('/users', 'users')->can('users.view');
        Route::get('/users/options', 'options')->can('users.view');
        Route::post('/users', 'saveUser')->can('users.create');
        Route::post('/users/{user}', 'saveUser')->can('users.update');
        Route::post('/users/{user}/password', 'reset')->can('users.reset-password');
        Route::post('/users/{user}/active', 'toggle')->can('users.deactivate');
        Route::get('/roles', 'roles')->can('roles.view');
        Route::post('/roles', 'saveRole')->can('roles.create');
        Route::post('/roles/{role}', 'saveRole')->can('roles.update');
        Route::post('/roles/{role}/permissions', 'permissions')->can('roles.assign-permission');
        Route::delete('/roles/{role}', 'remove')->can('roles.delete');
        Route::get('/activity','events')->can('activity-logs.view');
    });
});
