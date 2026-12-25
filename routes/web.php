<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationSelectionController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/organizations', [OrganizationSelectionController::class, 'index'])->name('organizations.index');
    Route::post('/organizations', [OrganizationSelectionController::class, 'store'])->name('organizations.store');
    Route::post('/organizations/{organization}/select', [OrganizationSelectionController::class, 'select'])
        ->middleware('organization.member')
        ->name('organizations.select');
    Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])
        ->middleware('organization.member')
        ->name('organizations.show');

    Route::get('/dashboard', DashboardController::class)
        ->middleware('organization')
        ->name('dashboard');

    Route::middleware('organization')->group(function () {
        Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
        Route::post('/modules/{standard:code}/activate', [ModuleController::class, 'activate'])
            ->name('modules.activate');
        Route::post('/modules/{standard:code}/deactivate', [ModuleController::class, 'deactivate'])
            ->name('modules.deactivate');
        Route::get('/modules/{standard:code}', [ModuleController::class, 'show'])
            ->middleware('module.active')
            ->name('modules.show');

        Route::get('/documents', [WorkspaceController::class, 'documents'])->name('documents');
        Route::get('/tasks', [WorkspaceController::class, 'tasks'])->name('tasks');
        Route::get('/audits', [WorkspaceController::class, 'audits'])->name('audits');
        Route::get('/settings', [WorkspaceController::class, 'settings'])->name('settings');
    });
});
