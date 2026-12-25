<?php
use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Http\Controllers\Admin\DashboardController;

Route::get('/admin/workspace/{section}',\Modules\Dashboard\Http\Controllers\Admin\WorkspaceSectionController::class)
    ->where('section','finance|reports|inventory|requisitions|buildings|construction')
    ->middleware(['auth','can:access-admin'])->name('admin.workspace.section');

Route::get('/admin/dashboard', DashboardController::class)
    ->middleware(['auth', 'can:access-admin'])
    ->name('admin.dashboard');

Route::prefix('admin/dashboard')->name('admin.dashboard.')->middleware(['auth','can:access-admin'])->group(function () {
    Route::get('/transactions',[\Modules\Dashboard\Http\Controllers\Admin\ProjectOverviewController::class,'data'])->name('transactions');
    Route::post('/transactions',[\Modules\Dashboard\Http\Controllers\Admin\ProjectOverviewController::class,'store'])->name('transactions.store');
    Route::put('/settings',[\Modules\Dashboard\Http\Controllers\Admin\ProjectOverviewController::class,'settings'])->name('settings');
});
