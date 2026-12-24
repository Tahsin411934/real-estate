<?php

use Illuminate\Support\Facades\Route;
use Modules\Projects\Http\Controllers\Admin\ProjectsController as AdminProjectsController;
use Modules\Projects\Http\Controllers\ProjectsController;
use Modules\Projects\Http\Controllers\Admin\InventoryController;
use Modules\Projects\Http\Controllers\Admin\SubscriptionController;
use Modules\Projects\Http\Controllers\Admin\SubscriptionPlanController;
use Modules\Projects\Http\Controllers\Admin\PlatformDashboardController;
use Modules\Projects\Http\Controllers\Admin\SubscriptionReportController;
use Modules\Projects\Http\Controllers\Admin\ProjectWorkspaceController;

Route::middleware(['auth','can:access-admin','can:manage-access'])->group(function () {
    Route::post('/platform/workspace',[ProjectWorkspaceController::class,'select'])->name('platform.workspace.select');
    Route::delete('/platform/workspace',[ProjectWorkspaceController::class,'clear'])->name('platform.workspace.clear');
    Route::get('/platform/dashboard',PlatformDashboardController::class)->name('platform.dashboard');
    Route::get('/platform/subscription-report',[SubscriptionReportController::class,'index'])->name('platform.subscription-report');
    Route::get('/platform/subscription-report/data/{kind}',[SubscriptionReportController::class,'data'])->where('kind','projects|invoices|payments')->name('platform.subscription-report.data');
    Route::get('/platform/subscription-report/export/{kind}',[SubscriptionReportController::class,'export'])->where('kind','projects|invoices|payments')->name('platform.subscription-report.export');
    Route::get('/platform/dashboard/data/{kind}',[PlatformDashboardController::class,'data'])->where('kind','dues|renewals|payments')->name('platform.dashboard.data');
});

Route::prefix('platform/subscription-plans')->name('platform.plans.')->middleware(['auth','can:access-admin','can:manage-access'])->group(function () {
    Route::get('/', [SubscriptionPlanController::class,'index'])->name('index');
    Route::get('/data', [SubscriptionPlanController::class,'data'])->name('data');
    Route::get('/create', [SubscriptionPlanController::class,'form'])->name('create');
    Route::post('/', [SubscriptionPlanController::class,'save'])->name('store');
    Route::get('/{plan}/edit', [SubscriptionPlanController::class,'form'])->whereNumber('plan')->name('edit');
    Route::put('/{plan}', [SubscriptionPlanController::class,'save'])->whereNumber('plan')->name('update');
});

Route::prefix('platform/projects')->name('platform.projects.')->middleware(['auth','can:access-admin','can:manage-access'])->group(function () {
    Route::get('/', [SubscriptionController::class,'index'])->name('index');
    Route::get('/data', [SubscriptionController::class,'data'])->name('data');
    Route::get('/create', [SubscriptionController::class,'create'])->name('create');
    Route::post('/', [SubscriptionController::class,'store'])->name('store');
    Route::get('/{project}/edit', [SubscriptionController::class,'edit'])->whereNumber('project')->name('edit');
    Route::put('/{project}', [SubscriptionController::class,'update'])->whereNumber('project')->name('update');
    Route::get('/{project}/admin/password', [SubscriptionController::class,'passwordForm'])->whereNumber('project')->name('password');
    Route::post('/{project}/admin/password', [SubscriptionController::class,'resetPassword'])->whereNumber('project')->middleware('throttle:10,1')->name('password.reset');
    Route::post('/{project}/subscription/reminder', [SubscriptionController::class,'reminder'])->whereNumber('project')->middleware('throttle:10,1')->name('reminder');
    Route::get('/{project}/subscription/change', [SubscriptionController::class,'changeForm'])->whereNumber('project')->name('change');
    Route::post('/{project}/subscription/change', [SubscriptionController::class,'changePlan'])->whereNumber('project')->name('change.store');
    Route::delete('/{project}/subscription/change', [SubscriptionController::class,'cancelPlan'])->whereNumber('project')->name('change.cancel');
    Route::post('/{project}/subscription/access', [SubscriptionController::class,'access'])->whereNumber('project')->name('access');
    Route::get('/{project}/subscription/history', [SubscriptionController::class,'history'])->whereNumber('project')->name('history');
    Route::get('/{project}', [SubscriptionController::class,'show'])->whereNumber('project')->name('show');
    Route::get('/{project}/invoices/data', [SubscriptionController::class,'invoiceData'])->whereNumber('project')->name('invoices.data');
    Route::get('/{project}/invoices/{invoice}/payment', [SubscriptionController::class,'paymentForm'])->whereNumber(['project','invoice'])->name('payment');
    Route::post('/{project}/invoices/{invoice}/paid', [SubscriptionController::class,'paid'])->whereNumber(['project','invoice'])->name('paid');
});

Route::prefix('admin/inventory/{kind}')->name('admin.inventory.')
    ->where(['kind' => 'buildings|floors|properties|availability|history'])
    ->middleware(['auth', 'can:access-admin', 'can:view-admin-inventory'])
    ->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('/data', [InventoryController::class, 'data'])->name('data');
        Route::get('/options', [InventoryController::class, 'options'])->name('options');
        Route::get('/create', [InventoryController::class, 'createBuilding'])->name('create');
        Route::post('/create', [InventoryController::class, 'storeBuilding'])->name('create-store');
        Route::get('/{record}/edit-page', [InventoryController::class, 'editBuilding'])->whereNumber('record')->name('building-edit');
        Route::patch('/{record}/save-building', [InventoryController::class, 'updateBuilding'])->whereNumber('record')->name('building-update');
        Route::post('/', [InventoryController::class, 'store'])->name('store');
        Route::get('/{record}/edit', [InventoryController::class, 'edit'])->whereNumber('record')->name('edit');
        Route::patch('/{record}', [InventoryController::class, 'update'])->whereNumber('record')->name('update');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('projects', ProjectsController::class)->except(['index', 'show'])->names('projects');
});

Route::prefix('admin/projects')->name('admin.projects.')
    ->middleware(['auth', 'can:access-admin', 'can:view-admin-projects'])
    ->group(function () {
        Route::get('/', [AdminProjectsController::class, 'index'])->name('index');
        Route::get('/data', [AdminProjectsController::class, 'data'])->name('data');
        Route::post('/', [AdminProjectsController::class, 'store'])->name('store');
        Route::get('/{project}/edit-data', [AdminProjectsController::class, 'edit'])->whereNumber('project')->name('edit');
        Route::get('/{project}/images/{image}', [AdminProjectsController::class, 'image'])->whereNumber(['project', 'image'])->name('image');
        Route::patch('/{project}', [AdminProjectsController::class, 'update'])->whereNumber('project')->name('update');
    });
