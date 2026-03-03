<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AdminAuthController;

Route::post('/applications', [ApplicationController::class, 'store']);
Route::post('/admin/login', [AdminAuthController::class, 'login']);

Route::middleware('admin.token')->group(function () {
    Route::get('/admin/me', [AdminAuthController::class, 'me']);
    Route::post('/admin/logout', [AdminAuthController::class, 'logout']);
    Route::get('/applications', [ApplicationController::class, 'index']);
});
