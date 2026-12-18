<?php
use Modules\Sales\Http\Controllers\Admin\PropertyInquiryController;
use Illuminate\Support\Facades\Route;
use Modules\Sales\Http\Controllers\Admin\BookingController;
use Modules\Sales\Http\Controllers\Admin\AgreementController;

Route::prefix('admin/agreements')->name('admin.agreements.')->middleware(['auth', 'can:access-admin', 'can:view-agreements'])->group(function () {
    Route::get('/', [AgreementController::class, 'index'])->name('index');
    Route::get('/data', [AgreementController::class, 'data'])->name('data');
    Route::get('/from-booking/{booking}', [AgreementController::class, 'create'])->whereNumber('booking')->name('create');
    Route::post('/from-booking/{booking}', [AgreementController::class, 'store'])->whereNumber('booking')->name('store');
    Route::get('/{agreement}', [AgreementController::class, 'show'])->whereNumber('agreement')->name('show');
});

Route::prefix('admin/bookings')->name('admin.bookings.')->middleware(['auth', 'can:access-admin', 'can:view-bookings'])->group(function () {
    Route::get('/', [BookingController::class, 'index'])->name('index');
    Route::get('/data', [BookingController::class, 'data'])->name('data');
    Route::get('/options', [BookingController::class, 'options'])->name('options');
    Route::get('/layout', [BookingController::class, 'layout'])->name('layout');
    Route::get('/create', [BookingController::class, 'create'])->name('create');
    Route::get('/cancellations', [BookingController::class, 'index'])->name('cancellations');
    Route::post('/', [BookingController::class, 'store'])->name('store');
    Route::get('/{booking}', [BookingController::class, 'show'])->whereNumber('booking')->name('show');
    Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->whereNumber('booking')->name('cancel');
});

Route::get('/admin/contact-messages', [PropertyInquiryController::class, 'index'])
    ->middleware(['auth', 'can:access-admin', 'can:view-contact-messages'])->name('admin.contact-messages.index');

Route::prefix('admin/property-inquiries')->name('admin.property-inquiries.')
    ->middleware(['auth', 'can:access-admin', 'can:view-contact-messages'])->group(function () {
        Route::get('/', [PropertyInquiryController::class, 'index'])->name('index');
        Route::get('/data', [PropertyInquiryController::class, 'data'])->name('data');
    });
