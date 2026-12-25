<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Iso22000AuditController;
use App\Http\Controllers\Iso22000CapaController;
use App\Http\Controllers\Iso22000DocumentController;
use App\Http\Controllers\Iso22000HazardController;
use App\Http\Controllers\Iso22000RegisterController;
use App\Http\Controllers\Iso22000ReportController;
use App\Http\Controllers\Iso27001AuditController;
use App\Http\Controllers\Iso27001CapaController;
use App\Http\Controllers\Iso27001DocumentController;
use App\Http\Controllers\Iso27001RegisterController;
use App\Http\Controllers\Iso27001ReportController;
use App\Http\Controllers\Iso27001RiskController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationSelectionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

foreach ([
    'organization',
    'document',
    'version',
    'template',
    'record',
    'attachment',
    'hazard',
    'risk',
    'audit',
    'item',
    'finding',
    'capa',
    'task',
    'notification',
] as $parameter) {
    Route::pattern($parameter, '[0-9]+');
}

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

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
        Route::get('/documents/{document}', [DocumentController::class, 'show'])
            ->whereNumber('document')
            ->name('documents.show');
        Route::get('/documents/{document}/versions/{version}/download', [DocumentController::class, 'download'])
            ->whereNumber('document')
            ->whereNumber('version')
            ->name('documents.versions.download');

        Route::prefix('iso-22000/registers')->name('iso22000.registers.')->group(function () {
            Route::get('/', [Iso22000RegisterController::class, 'index'])->name('index');
            Route::get('/templates', [Iso22000RegisterController::class, 'templates'])->name('templates');
            Route::get('/templates/{template}', [Iso22000RegisterController::class, 'showTemplate'])->name('templates.show');
            Route::put('/templates/{template}', [Iso22000RegisterController::class, 'updateTemplate'])->name('templates.update');
            Route::get('/create', [Iso22000RegisterController::class, 'create'])->name('create');
            Route::post('/', [Iso22000RegisterController::class, 'store'])->name('store');
            Route::get('/export', [Iso22000RegisterController::class, 'exportIndex'])->name('export');
            Route::get('/{record}', [Iso22000RegisterController::class, 'show'])->name('show');
            Route::get('/{record}/edit', [Iso22000RegisterController::class, 'edit'])->name('edit');
            Route::put('/{record}', [Iso22000RegisterController::class, 'update'])->name('update');
            Route::post('/{record}/submit', [Iso22000RegisterController::class, 'submit'])->name('submit');
            Route::post('/{record}/review', [Iso22000RegisterController::class, 'review'])->name('review');
            Route::post('/{record}/archive', [Iso22000RegisterController::class, 'archive'])->name('archive');
            Route::get('/{record}/export/{format}', [Iso22000RegisterController::class, 'exportRecord'])->name('records.export');
            Route::get('/{record}/attachments/{attachment}/download', [Iso22000RegisterController::class, 'download'])
                ->name('attachments.download');
        });

        Route::prefix('iso-27001/registers')->name('iso27001.registers.')->group(function () {
            Route::get('/', [Iso27001RegisterController::class, 'index'])->name('index');
            Route::get('/templates', [Iso27001RegisterController::class, 'templates'])->name('templates');
            Route::get('/templates/{template}', [Iso27001RegisterController::class, 'showTemplate'])->name('templates.show');
            Route::put('/templates/{template}', [Iso27001RegisterController::class, 'updateTemplate'])->name('templates.update');
            Route::get('/create', [Iso27001RegisterController::class, 'create'])->name('create');
            Route::post('/', [Iso27001RegisterController::class, 'store'])->name('store');
            Route::get('/export', [Iso27001RegisterController::class, 'exportIndex'])->name('export');
            Route::get('/{record}', [Iso27001RegisterController::class, 'show'])->name('show');
            Route::get('/{record}/edit', [Iso27001RegisterController::class, 'edit'])->name('edit');
            Route::put('/{record}', [Iso27001RegisterController::class, 'update'])->name('update');
            Route::post('/{record}/submit', [Iso27001RegisterController::class, 'submit'])->name('submit');
            Route::post('/{record}/review', [Iso27001RegisterController::class, 'review'])->name('review');
            Route::post('/{record}/archive', [Iso27001RegisterController::class, 'archive'])->name('archive');
            Route::get('/{record}/export/{format}', [Iso27001RegisterController::class, 'exportRecord'])->name('records.export');
            Route::get('/{record}/attachments/{attachment}/download', [Iso27001RegisterController::class, 'download'])
                ->name('attachments.download');
        });

        Route::prefix('iso-22000/hazards')->name('iso22000.hazards.')->group(function () {
            Route::get('/', [Iso22000HazardController::class, 'index'])->name('index');
            Route::get('/criteria', [Iso22000HazardController::class, 'criteria'])->name('criteria');
            Route::put('/criteria', [Iso22000HazardController::class, 'updateCriteria'])->name('criteria.update');
            Route::get('/create', [Iso22000HazardController::class, 'create'])->name('create');
            Route::post('/', [Iso22000HazardController::class, 'store'])->name('store');
            Route::get('/{hazard}', [Iso22000HazardController::class, 'show'])->name('show');
            Route::get('/{hazard}/edit', [Iso22000HazardController::class, 'edit'])->name('edit');
            Route::put('/{hazard}', [Iso22000HazardController::class, 'update'])->name('update');
            Route::post('/{hazard}/submit', [Iso22000HazardController::class, 'submit'])->name('submit');
            Route::post('/{hazard}/review', [Iso22000HazardController::class, 'review'])->name('review');
            Route::post('/{hazard}/archive', [Iso22000HazardController::class, 'archive'])->name('archive');
        });

        Route::prefix('iso-22000/audits')->name('iso22000.audits.')->group(function () {
            Route::get('/', [Iso22000AuditController::class, 'index'])->name('index');
            Route::get('/programs/create', [Iso22000AuditController::class, 'createProgram'])->name('programs.create');
            Route::post('/programs', [Iso22000AuditController::class, 'storeProgram'])->name('programs.store');
            Route::get('/create', [Iso22000AuditController::class, 'create'])->name('create');
            Route::post('/', [Iso22000AuditController::class, 'store'])->name('store');
            Route::get('/{audit}', [Iso22000AuditController::class, 'show'])->name('show');
            Route::get('/{audit}/edit', [Iso22000AuditController::class, 'edit'])->name('edit');
            Route::put('/{audit}', [Iso22000AuditController::class, 'update'])->name('update');
            Route::put('/{audit}/checklist/{item}', [Iso22000AuditController::class, 'updateChecklistItem'])->name('checklist.update');
            Route::post('/{audit}/findings', [Iso22000AuditController::class, 'storeFinding'])->name('findings.store');
            Route::put('/{audit}/findings/{finding}', [Iso22000AuditController::class, 'updateFinding'])->name('findings.update');
            Route::post('/{audit}/report', [Iso22000AuditController::class, 'report'])->name('report');
            Route::post('/{audit}/close', [Iso22000AuditController::class, 'close'])->name('close');
        });

        Route::prefix('iso-22000/documents')->name('iso22000.documents.')->group(function () {
            Route::get('/', [Iso22000DocumentController::class, 'index'])->name('index');
            Route::get('/create', [Iso22000DocumentController::class, 'create'])->name('create');
            Route::post('/', [Iso22000DocumentController::class, 'store'])->name('store');
            Route::get('/{document}', [Iso22000DocumentController::class, 'show'])->name('show');
            Route::get('/{document}/edit', [Iso22000DocumentController::class, 'edit'])->name('edit');
            Route::put('/{document}', [Iso22000DocumentController::class, 'update'])->name('update');
            Route::post('/{document}/versions', [Iso22000DocumentController::class, 'storeVersion'])->name('versions.store');
            Route::post('/{document}/submit', [Iso22000DocumentController::class, 'submit'])->name('submit');
            Route::post('/{document}/decide', [Iso22000DocumentController::class, 'decide'])->name('decide');
            Route::post('/{document}/obsolete', [Iso22000DocumentController::class, 'obsolete'])->name('obsolete');
            Route::get('/{document}/versions/{version}/download', [Iso22000DocumentController::class, 'download'])
                ->name('versions.download');
        });

        Route::prefix('iso-27001/documents')->name('iso27001.documents.')->group(function () {
            Route::get('/', [Iso27001DocumentController::class, 'index'])->name('index');
            Route::get('/create', [Iso27001DocumentController::class, 'create'])->name('create');
            Route::post('/', [Iso27001DocumentController::class, 'store'])->name('store');
            Route::get('/{document}', [Iso27001DocumentController::class, 'show'])->name('show');
            Route::get('/{document}/edit', [Iso27001DocumentController::class, 'edit'])->name('edit');
            Route::put('/{document}', [Iso27001DocumentController::class, 'update'])->name('update');
            Route::post('/{document}/versions', [Iso27001DocumentController::class, 'storeVersion'])->name('versions.store');
            Route::post('/{document}/submit', [Iso27001DocumentController::class, 'submit'])->name('submit');
            Route::post('/{document}/decide', [Iso27001DocumentController::class, 'decide'])->name('decide');
            Route::post('/{document}/obsolete', [Iso27001DocumentController::class, 'obsolete'])->name('obsolete');
            Route::get('/{document}/versions/{version}/download', [Iso27001DocumentController::class, 'download'])
                ->name('versions.download');
        });

        Route::prefix('iso-22000/reports')->name('iso22000.reports.')->group(function () {
            Route::get('/', [Iso22000ReportController::class, 'index'])->name('index');
            Route::get('/{report}', [Iso22000ReportController::class, 'show'])->name('show');
            Route::get('/{report}/export/{format}', [Iso22000ReportController::class, 'export'])->name('export');
        });

        Route::prefix('iso-27001/reports')->name('iso27001.reports.')->group(function () {
            Route::get('/', [Iso27001ReportController::class, 'index'])->name('index');
            Route::get('/{report}', [Iso27001ReportController::class, 'show'])->name('show');
            Route::get('/{report}/export/{format}', [Iso27001ReportController::class, 'export'])->name('export');
        });

        Route::prefix('iso-22000/capa')->name('iso22000.capa.')->group(function () {
            Route::get('/', [Iso22000CapaController::class, 'index'])->name('index');
            Route::get('/create', [Iso22000CapaController::class, 'create'])->name('create');
            Route::post('/', [Iso22000CapaController::class, 'store'])->name('store');
            Route::get('/{capa}', [Iso22000CapaController::class, 'show'])->name('show');
            Route::get('/{capa}/edit', [Iso22000CapaController::class, 'edit'])->name('edit');
            Route::put('/{capa}', [Iso22000CapaController::class, 'update'])->name('update');
            Route::post('/{capa}/submit', [Iso22000CapaController::class, 'submit'])->name('submit');
            Route::post('/{capa}/verify', [Iso22000CapaController::class, 'verify'])->name('verify');
            Route::post('/{capa}/close', [Iso22000CapaController::class, 'close'])->name('close');
        });

        Route::prefix('iso-27001/risks')->name('iso27001.risks.')->group(function () {
            Route::get('/', [Iso27001RiskController::class, 'index'])->name('index');
            Route::get('/criteria', [Iso27001RiskController::class, 'criteria'])->name('criteria');
            Route::put('/criteria', [Iso27001RiskController::class, 'updateCriteria'])->name('criteria.update');
            Route::get('/create', [Iso27001RiskController::class, 'create'])->name('create');
            Route::post('/', [Iso27001RiskController::class, 'store'])->name('store');
            Route::get('/{risk}', [Iso27001RiskController::class, 'show'])->name('show');
            Route::get('/{risk}/edit', [Iso27001RiskController::class, 'edit'])->name('edit');
            Route::put('/{risk}', [Iso27001RiskController::class, 'update'])->name('update');
            Route::post('/{risk}/submit', [Iso27001RiskController::class, 'submit'])->name('submit');
            Route::post('/{risk}/review', [Iso27001RiskController::class, 'review'])->name('review');
            Route::post('/{risk}/archive', [Iso27001RiskController::class, 'archive'])->name('archive');
        });

        Route::prefix('iso-27001/audits')->name('iso27001.audits.')->group(function () {
            Route::get('/', [Iso27001AuditController::class, 'index'])->name('index');
            Route::get('/programs/create', [Iso27001AuditController::class, 'createProgram'])->name('programs.create');
            Route::post('/programs', [Iso27001AuditController::class, 'storeProgram'])->name('programs.store');
            Route::get('/create', [Iso27001AuditController::class, 'create'])->name('create');
            Route::post('/', [Iso27001AuditController::class, 'store'])->name('store');
            Route::get('/{audit}', [Iso27001AuditController::class, 'show'])->name('show');
            Route::get('/{audit}/edit', [Iso27001AuditController::class, 'edit'])->name('edit');
            Route::put('/{audit}', [Iso27001AuditController::class, 'update'])->name('update');
            Route::put('/{audit}/checklist/{item}', [Iso27001AuditController::class, 'updateChecklistItem'])->name('checklist.update');
            Route::post('/{audit}/findings', [Iso27001AuditController::class, 'storeFinding'])->name('findings.store');
            Route::put('/{audit}/findings/{finding}', [Iso27001AuditController::class, 'updateFinding'])->name('findings.update');
            Route::post('/{audit}/report', [Iso27001AuditController::class, 'report'])->name('report');
            Route::post('/{audit}/close', [Iso27001AuditController::class, 'close'])->name('close');
        });

        Route::prefix('iso-27001/capa')->name('iso27001.capa.')->group(function () {
            Route::get('/', [Iso27001CapaController::class, 'index'])->name('index');
            Route::get('/create', [Iso27001CapaController::class, 'create'])->name('create');
            Route::post('/', [Iso27001CapaController::class, 'store'])->name('store');
            Route::get('/{capa}', [Iso27001CapaController::class, 'show'])->name('show');
            Route::get('/{capa}/edit', [Iso27001CapaController::class, 'edit'])->name('edit');
            Route::put('/{capa}', [Iso27001CapaController::class, 'update'])->name('update');
            Route::post('/{capa}/submit', [Iso27001CapaController::class, 'submit'])->name('submit');
            Route::post('/{capa}/verify', [Iso27001CapaController::class, 'verify'])->name('verify');
            Route::post('/{capa}/close', [Iso27001CapaController::class, 'close'])->name('close');
        });

        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks');
        Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
        Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::post('/tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
        Route::post('/tasks/{task}/cancel', [TaskController::class, 'cancel'])->name('tasks.cancel');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

        Route::get('/audits', [WorkspaceController::class, 'audits'])->name('audits');
        Route::get('/settings', [WorkspaceController::class, 'settings'])->name('settings');
    });
});
