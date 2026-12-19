<?php

use Illuminate\Support\Facades\Route;
use Modules\Construction\Http\Controllers\ConstructionController;
use Modules\Construction\Http\Controllers\MemberProgressController;

Route::prefix('admin/construction/{kind}')->name('admin.construction.')
    ->where(['kind' => 'milestones|updates'])->middleware(['auth', 'can:access-admin', 'can:view-construction'])->group(function () {
        Route::get('/', [ConstructionController::class, 'index'])->name('index');
        Route::get('/data', [ConstructionController::class, 'data'])->name('data');
        Route::get('/create', [ConstructionController::class, 'create'])->name('create');
        Route::post('/', [ConstructionController::class, 'store'])->name('store');
        Route::get('/{record}', [ConstructionController::class, 'show'])->whereNumber('record')->name('show');
        Route::get('/{record}/edit', [ConstructionController::class, 'edit'])->whereNumber('record')->name('edit');
        Route::patch('/{record}', [ConstructionController::class, 'update'])->whereNumber('record')->name('update');
    });
Route::get('/admin/construction/images/{image}', [ConstructionController::class, 'image'])
    ->whereNumber('image')->middleware(['auth', 'can:access-admin', 'can:view-construction'])->name('admin.construction.image');

Route::prefix('member/construction')->name('member.construction.')->middleware('auth')->group(function () {
    Route::get('/', [MemberProgressController::class, 'index'])->name('index');
    Route::get('/updates/{update}', [MemberProgressController::class, 'show'])->whereNumber('update')->name('show');
    Route::get('/images/{image}', [MemberProgressController::class, 'image'])->whereNumber('image')->name('image');
});
