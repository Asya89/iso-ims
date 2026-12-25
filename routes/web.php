<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationSelectionController;
use App\Http\Controllers\RegisterController;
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

        Route::get('/documents', [DocumentController::class, 'index'])->name('documents');
        Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
        Route::get('/documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
        Route::put('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
        Route::post('/documents/{document}/archive', [DocumentController::class, 'archive'])->name('documents.archive');
        Route::post('/documents/{document}/versions', [DocumentController::class, 'storeVersion'])->name('documents.versions.store');
        Route::get('/documents/{document}/versions/{version}/download', [DocumentController::class, 'download'])
            ->name('documents.versions.download');

        Route::get('/registers', [RegisterController::class, 'index'])->name('registers');
        Route::get('/registers/templates', [RegisterController::class, 'templates'])->name('registers.templates');
        Route::get('/registers/templates/{template}', [RegisterController::class, 'showTemplate'])->name('registers.templates.show');
        Route::put('/registers/templates/{template}', [RegisterController::class, 'updateTemplate'])->name('registers.templates.update');
        Route::get('/registers/create', [RegisterController::class, 'create'])->name('registers.create');
        Route::post('/registers', [RegisterController::class, 'store'])->name('registers.store');
        Route::get('/registers/export', [RegisterController::class, 'exportIndex'])->name('registers.export');
        Route::get('/registers/{record}', [RegisterController::class, 'show'])->name('registers.show');
        Route::get('/registers/{record}/edit', [RegisterController::class, 'edit'])->name('registers.edit');
        Route::put('/registers/{record}', [RegisterController::class, 'update'])->name('registers.update');
        Route::post('/registers/{record}/submit', [RegisterController::class, 'submit'])->name('registers.submit');
        Route::post('/registers/{record}/review', [RegisterController::class, 'review'])->name('registers.review');
        Route::post('/registers/{record}/archive', [RegisterController::class, 'archive'])->name('registers.archive');
        Route::get('/registers/{record}/export/{format}', [RegisterController::class, 'exportRecord'])->name('registers.records.export');
        Route::get('/registers/{record}/attachments/{attachment}/download', [RegisterController::class, 'download'])
            ->name('registers.attachments.download');

        Route::get('/tasks', [WorkspaceController::class, 'tasks'])->name('tasks');
        Route::get('/audits', [WorkspaceController::class, 'audits'])->name('audits');
        Route::get('/settings', [WorkspaceController::class, 'settings'])->name('settings');
    });
});
