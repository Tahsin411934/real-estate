<?php
use Modules\Website\Http\Controllers\ContactMessageController;

use Illuminate\Support\Facades\Route;
use Modules\Website\Http\Controllers\PublicProjectsController;
use Modules\Website\Http\Controllers\WebsiteController;

Route::get('/', [PublicProjectsController::class, 'home'])->name('website.home');
Route::view('/about', 'website::about')->name('website.about');
Route::view('/privacy-policy', 'website::privacy-policy')->name('website.privacy');
Route::view('/terms-and-conditions', 'website::terms')->name('website.terms');
Route::get('/projects', [PublicProjectsController::class, 'index'])->name('website.projects.index');
Route::get('/projects/{slug}', [PublicProjectsController::class, 'show'])
    ->where('slug', '(?!create$)[a-z0-9]+(?:-[a-z0-9]+)*')->name('website.projects.show');
Route::get('/projects/{slug}/images/{image}', [PublicProjectsController::class, 'image'])
    ->whereNumber('image')->name('website.projects.image');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('websites', WebsiteController::class)->names('website');
});

Route::post('/contact', [ContactMessageController::class, 'store'])
    ->middleware('throttle:5,1')->name('website.contact.store');
