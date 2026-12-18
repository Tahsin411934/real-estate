<?php
use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Http\Controllers\Admin\DashboardController;

Route::get('/admin/dashboard', DashboardController::class)
    ->middleware(['auth', 'can:access-admin'])
    ->name('admin.dashboard');
