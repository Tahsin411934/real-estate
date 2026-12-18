<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\AgreementController;
use App\Http\Controllers\Admin\InstallmentController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\MemberLedgerController;
use App\Http\Controllers\Admin\OwnershipController;
use App\Http\Controllers\Admin\AccessController;

Route::prefix('admin/access')->name('admin.access.')->middleware(['auth', 'can:access-admin', 'can:manage-access'])->group(function () {
    Route::get('/users', [AccessController::class, 'users'])->name('users');
    Route::get('/users/data', [AccessController::class, 'usersData'])->name('users.data');
    Route::get('/users/create', [AccessController::class, 'userForm'])->name('users.create');
    Route::post('/users', [AccessController::class, 'saveUser'])->name('users.store');
    Route::get('/users/{user}/edit', [AccessController::class, 'userForm'])->whereNumber('user')->name('users.edit');
    Route::put('/users/{user}', [AccessController::class, 'saveUser'])->whereNumber('user')->name('users.update');
    Route::get('/roles', [AccessController::class, 'roles'])->name('roles');
    Route::get('/roles/data', [AccessController::class, 'rolesData'])->name('roles.data');
    Route::get('/roles/create', [AccessController::class, 'roleForm'])->name('roles.create');
    Route::post('/roles', [AccessController::class, 'saveRole'])->name('roles.store');
    Route::get('/roles/{role}/edit', [AccessController::class, 'roleForm'])->whereNumber('role')->name('roles.edit');
    Route::put('/roles/{role}', [AccessController::class, 'saveRole'])->whereNumber('role')->name('roles.update');
    Route::get('/projects', [AccessController::class, 'projects'])->name('projects');
    Route::get('/projects/data', [AccessController::class, 'projectsData'])->name('projects.data');
    Route::post('/projects', [AccessController::class, 'grant'])->name('projects.grant');
    Route::delete('/projects', [AccessController::class, 'revoke'])->name('projects.revoke');
    Route::get('/activity', [AccessController::class, 'activity'])->name('activity');
    Route::get('/activity/data', [AccessController::class, 'activityData'])->name('activity.data');
});
use App\Http\Controllers\ContactMessageController;

Route::post('/contact', [ContactMessageController::class, 'store'])
    ->middleware('throttle:5,1')->name('website.contact.store');
Route::get('/admin/contact-messages', [ContactMessageController::class, 'index'])
    ->middleware(['auth', 'can:access-admin', 'can:view-contact-messages'])->name('admin.contact-messages.index');
Route::prefix('admin/property-inquiries')->name('admin.property-inquiries.')
    ->middleware(['auth', 'can:access-admin', 'can:view-contact-messages'])->group(function () {
        Route::get('/', [ContactMessageController::class, 'index'])->name('index');
        Route::get('/data', [ContactMessageController::class, 'data'])->name('data');
    });

Route::prefix('admin/ownership/{kind}')->where(['kind' => 'shares|allotments'])
    ->name('admin.ownership.')->middleware(['auth', 'can:access-admin', 'can:view-ownership'])->group(function () {
        Route::get('/', [OwnershipController::class, 'index'])->name('index');
        Route::get('/data', [OwnershipController::class, 'data'])->name('data');
        Route::post('/capacity/{project}', [OwnershipController::class, 'capacity'])->whereNumber('project')->name('capacity');
        Route::get('/{sale}/edit', [OwnershipController::class, 'edit'])->whereNumber('sale')->name('edit');
        Route::post('/{sale}', [OwnershipController::class, 'store'])->whereNumber('sale')->name('store');
    });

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

Route::prefix('admin/members')->name('admin.members.')->middleware(['auth', 'can:access-admin', 'can:view-members'])->group(function () {
    Route::get('/', [MemberController::class, 'index'])->name('index');
    Route::get('/data', [MemberController::class, 'data'])->name('data');
    Route::middleware('can:manage-members')->group(function () {
        Route::get('/create', [MemberController::class, 'create'])->name('create');
        Route::post('/', [MemberController::class, 'store'])->name('store');
        Route::get('/{member}/edit', [MemberController::class, 'edit'])->whereNumber('member')->name('edit');
        Route::patch('/{member}', [MemberController::class, 'update'])->whereNumber('member')->name('update');
        Route::post('/{member}/credentials', [MemberController::class, 'credentials'])->whereNumber('member')->middleware('throttle:6,1')->name('credentials');
        Route::post('/{member}/access', [MemberController::class, 'access'])->whereNumber('member')->name('access');
    });
    Route::get('/{member}', [MemberController::class, 'show'])->whereNumber('member')->name('show');
});

Route::get('/admin/dashboard', DashboardController::class)
    ->middleware(['auth', 'can:access-admin'])
    ->name('admin.dashboard');

Route::get('/dashboard', [MemberPortalController::class, 'dashboard'])->middleware('auth')->name('dashboard');
Route::get('/member/receipts/{receipt}', [MemberPortalController::class, 'receipt'])->whereNumber('receipt')->middleware('auth')->name('member.receipt');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
