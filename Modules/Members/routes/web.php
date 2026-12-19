<?php
use Illuminate\Support\Facades\Route;
use Modules\Members\Http\Controllers\Admin\MemberController;
use Modules\Members\Http\Controllers\MemberPortalController;
use Modules\Members\Http\Controllers\MemberEnrollmentController;

Route::get('/join', [MemberEnrollmentController::class, 'create'])->name('members.join');
Route::post('/join', [MemberEnrollmentController::class, 'store'])->middleware('throttle:5,1')->name('members.join.store');

Route::prefix('admin/members')->name('admin.members.')->middleware(['auth', 'can:access-admin', 'can:view-members'])->group(function () {
    Route::get('/', [MemberController::class, 'index'])->name('index');
    Route::get('/data', [MemberController::class, 'data'])->name('data');
    Route::middleware('can:manage-members')->group(function () {
        Route::post('/{member}/review', [MemberController::class, 'review'])->whereNumber('member')->name('review');
        Route::get('/create', [MemberController::class, 'create'])->name('create');
        Route::post('/', [MemberController::class, 'store'])->name('store');
        Route::get('/{member}/edit', [MemberController::class, 'edit'])->whereNumber('member')->name('edit');
        Route::patch('/{member}', [MemberController::class, 'update'])->whereNumber('member')->name('update');
        Route::post('/{member}/credentials', [MemberController::class, 'credentials'])->whereNumber('member')->middleware('throttle:6,1')->name('credentials');
        Route::post('/{member}/access', [MemberController::class, 'access'])->whereNumber('member')->name('access');
    });
    Route::get('/{member}', [MemberController::class, 'show'])->whereNumber('member')->name('show');
});

Route::get('/dashboard', [MemberPortalController::class, 'dashboard'])->middleware('auth')->name('dashboard');

Route::get('/member/receipts/{receipt}', [MemberPortalController::class, 'receipt'])->whereNumber('receipt')->middleware('auth')->name('member.receipt');
