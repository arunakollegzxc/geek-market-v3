<?php

use App\Http\Controllers\AdvertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureModerator;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');
Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');
Route::prefix('admin')->middleware(['auth', EnsureModerator::class])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('adverts/export', ExportController::class)->name('adverts.export');
    Route::get('adverts', [AdvertController::class, 'index'])->name('adverts.index');
    Route::get('adverts/{advert}', [AdvertController::class, 'show'])->name('adverts.show');
    Route::post('adverts/{advert}/status', [StatusController::class, 'store'])->name('adverts.status');
    Route::post('adverts/{advert}/services', [ServiceController::class, 'store'])->name('adverts.services.store');
    Route::post('adverts/{advert}/services/{advertService}/disable', [ServiceController::class, 'destroy'])->name('adverts.services.disable');
});
