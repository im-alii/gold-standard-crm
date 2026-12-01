<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::middleware(['auth'])->group(function () {
    Route::get('/home', [DashboardController::class, 'index'])->name('home');

    Route::get('/dashboard/owner', [DashboardController::class, 'owner'])
        ->middleware('role:Owner')->name('dashboard.owner');
    Route::get('/dashboard/vendor', [DashboardController::class, 'vendor'])
        ->middleware('role:Vendor')->name('dashboard.vendor');
    Route::get('/dashboard/closer', [DashboardController::class, 'closer'])
        ->middleware('role:LOA')->name('dashboard.closer');
    Route::get('/dashboard/vp', [DashboardController::class, 'vp'])
        ->middleware('role:VP')->name('dashboard.vp');
    Route::get('/dashboard/retention', [DashboardController::class, 'retention'])
        ->middleware('role:Retention Officer')->name('dashboard.retention');
});
