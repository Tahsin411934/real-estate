<?php
use Illuminate\Support\Facades\Route;
use Modules\Finance\Http\Controllers\Admin\InstallmentController;
use Modules\Finance\Http\Controllers\Admin\PaymentController;
use Modules\Finance\Http\Controllers\Admin\MemberLedgerController;

Route::prefix('admin/member-ledger')->name('admin.ledger.')->middleware(['auth', 'can:access-admin', 'can:view-ledger'])->group(function () {
    Route::get('/', [MemberLedgerController::class, 'index'])->name('index');
    Route::get('/members', [MemberLedgerController::class, 'members'])->name('members');
    Route::get('/agreements', [MemberLedgerController::class, 'agreements'])->name('agreements');
    Route::get('/data', [MemberLedgerController::class, 'data'])->name('data');
    Route::get('/export', [MemberLedgerController::class, 'export'])->name('export');
    Route::get('/print', [MemberLedgerController::class, 'export'])->name('print');
});

Route::prefix('admin/payments')->name('admin.payments.')->middleware(['auth', 'can:access-admin', 'can:view-payments'])->group(function () {
    Route::get('/', [PaymentController::class, 'index'])->name('index');
    Route::get('/data', [PaymentController::class, 'data'])->name('data');
    Route::get('/create', [PaymentController::class, 'create'])->name('create');
    Route::get('/agreements', [PaymentController::class, 'agreements'])->name('agreements');
    Route::get('/sale/{sale}', [PaymentController::class, 'summary'])->whereNumber('sale')->name('summary');
    Route::get('/receipts', [PaymentController::class, 'index'])->name('receipts');
    Route::get('/reversals', [PaymentController::class, 'index'])->name('reversals');
    Route::get('/receipts/{receipt}', [PaymentController::class, 'receipt'])->whereNumber('receipt')->name('receipt');
    Route::post('/', [PaymentController::class, 'store'])->name('store');
    Route::get('/{payment}', [PaymentController::class, 'show'])->whereNumber('payment')->name('show');
    Route::post('/{payment}/reverse', [PaymentController::class, 'reverse'])->whereNumber('payment')->name('reverse');
});

Route::prefix('admin/installments')->name('admin.installments.')->middleware(['auth', 'can:access-admin', 'can:view-installments'])->group(function () {
    Route::get('/', [InstallmentController::class, 'index'])->name('index');
    Route::get('/data', [InstallmentController::class, 'data'])->name('data');
    Route::get('/{sale}', [InstallmentController::class, 'edit'])->whereNumber('sale')->name('edit');
    Route::post('/{sale}/preview', [InstallmentController::class, 'preview'])->whereNumber('sale')->name('preview');
    Route::post('/{sale}', [InstallmentController::class, 'store'])->whereNumber('sale')->name('store');
});
