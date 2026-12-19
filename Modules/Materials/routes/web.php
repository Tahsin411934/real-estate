<?php

use Illuminate\Support\Facades\Route;
use Modules\Materials\Http\Controllers\MaterialsController;

Route::prefix('admin/materials')->name('admin.materials.')
    ->middleware(['auth', 'can:access-admin', 'can:view-materials'])->group(function () {
        Route::get('/{kind}', [MaterialsController::class, 'index'])->where('kind', 'catalog|stock|requisitions|approvals|transactions|movements')->name('index');
        Route::get('/{kind}/data', [MaterialsController::class, 'data'])->where('kind', 'catalog|stock|requisitions|approvals|transactions|movements')->name('data');
        Route::post('/catalog', [MaterialsController::class, 'saveMaterial'])->name('catalog.store');
        Route::get('/catalog/{material}/edit', [MaterialsController::class, 'editMaterial'])->whereNumber('material')->name('catalog.edit');
        Route::patch('/catalog/{material}', [MaterialsController::class, 'saveMaterial'])->whereNumber('material')->name('catalog.update');
        Route::post('/requisitions', [MaterialsController::class, 'storeRequisition'])->name('requisitions.store');
        Route::get('/requisitions/{requisition}/edit', [MaterialsController::class, 'editRequisition'])->whereNumber('requisition')->name('requisitions.edit');
        Route::patch('/requisitions/{requisition}', [MaterialsController::class, 'updateRequisition'])->whereNumber('requisition')->name('requisitions.update');
        Route::get('/requisitions/{requisition}', [MaterialsController::class, 'show'])->whereNumber('requisition')->name('requisitions.show');
        Route::post('/requisitions/{requisition}/{action}', [MaterialsController::class, 'transition'])->whereNumber('requisition')->where('action', 'submit|approve|reject')->name('requisitions.transition');
        Route::post('/receipts', [MaterialsController::class, 'receipt'])->name('receipts.store');
        Route::post('/issues', [MaterialsController::class, 'issue'])->name('issues.store');
        Route::get('/issues/options', [MaterialsController::class, 'issueOptions'])->name('issues.options');
    });
