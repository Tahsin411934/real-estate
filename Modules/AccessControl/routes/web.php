<?php
use Illuminate\Support\Facades\Route;
use Modules\AccessControl\Http\Controllers\ProfileController;
use Modules\AccessControl\Http\Controllers\Admin\AccessController;
use Modules\AccessControl\Http\Controllers\Admin\ProjectTeamController;

Route::prefix('admin/team/{kind}')->name('admin.team.')->where(['kind'=>'users|roles'])->middleware(['auth','can:access-admin','can:manage-project-team'])->group(function () {
    Route::get('/',[ProjectTeamController::class,'index'])->name('index');
    Route::get('/data',[ProjectTeamController::class,'data'])->name('data');
    Route::post('/',[ProjectTeamController::class,'save'])->name('store');
    Route::get('/{record}/edit',[ProjectTeamController::class,'edit'])->whereNumber('record')->name('edit');
    Route::patch('/{record}',[ProjectTeamController::class,'save'])->whereNumber('record')->name('update');
});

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


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
require __DIR__.'/auth.php';
