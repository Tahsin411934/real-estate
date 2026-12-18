<?php
use Illuminate\Support\Facades\Route;
use Modules\Ownership\Http\Controllers\Admin\OwnershipController;

Route::prefix('admin/ownership/{kind}')->where(['kind' => 'shares|allotments'])
    ->name('admin.ownership.')->middleware(['auth', 'can:access-admin', 'can:view-ownership'])->group(function () {
        Route::get('/', [OwnershipController::class, 'index'])->name('index');
        Route::get('/data', [OwnershipController::class, 'data'])->name('data');
        Route::post('/capacity/{project}', [OwnershipController::class, 'capacity'])->whereNumber('project')->name('capacity');
        Route::get('/{sale}/edit', [OwnershipController::class, 'edit'])->whereNumber('sale')->name('edit');
        Route::post('/{sale}', [OwnershipController::class, 'store'])->whereNumber('sale')->name('store');
    });
