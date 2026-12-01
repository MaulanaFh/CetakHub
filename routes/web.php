<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;

Route::get('/', function () {
    return 'Selamat datang di CetakHub!';
});

Route::get('/about', function () {
    return 'CetakHub adalah aplikasi manajemen operasional percetakan.';
});

Route::get('/dashboard', [DashboardController::class, 'index']);

Route::get('/customers', [CustomerController::class, 'index']);