<?php

use App\Http\Controllers\Admin\AdministrationController;
use App\Http\Controllers\Admin\AppSettingController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\PortabilityController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\Documentation\ActivityReportController;
use App\Http\Controllers\Documentation\DocumentController;
use App\Http\Controllers\Documentation\MonthlyReportController;
use App\Http\Controllers\Itam\AssetController as ItamAssetController;
use App\Http\Controllers\Operations\DiagnosticReportController;
use App\Http\Controllers\Operations\RemoteDirectoryController;
use App\Http\Controllers\Operations\ScriptController;
use App\Http\Controllers\Operations\TroubleshootController;
use App\Http\Controllers\Procurement\ActivityController as ProcurementActivityController;
use App\Http\Controllers\Procurement\HandoverController as ProcurementHandoverController;
use App\Http\Controllers\Procurement\NotificationController as ProcurementNotificationController;
use App\Http\Controllers\Procurement\PurchaseRequestController;
use App\Http\Controllers\Procurement\ReportController as ProcurementReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Utilities\ExternalToolController;
use App\Http\Controllers\Utilities\UtilityController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autentikasi (Phase 2B)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/search', GlobalSearchController::class)->name('search.index');
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

    /*
    |--------------------------------------------------------------------------
    | Phase 2: System Configuration & Administration
    | (2A: Konfigurasi, Master Data, Audit Log | 2B: Users, Roles & Permissions)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->middleware('permission:admin.access')->group(function (): void {
        Route::get('/', AdministrationController::class)->name('index');

        Route::middleware('permission:settings.manage')->group(function (): void {
            Route::get('/settings', [AppSettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [AppSettingController::class, 'update'])->name('settings.update');

            Route::prefix('portability')->name('portability.')->group(function (): void {
                Route::get('/', [PortabilityController::class, 'index'])->name('index');
                Route::get('/export', [PortabilityController::class, 'export'])->name('export');
                Route::post('/import', [PortabilityController::class, 'import'])->name('import');
            });
        });

        Route::middleware('permission:master_data.manage')->group(function (): void {
            Route::prefix('departments')->name('departments.')->group(function (): void {
                Route::get('/', [DepartmentController::class, 'index'])->name('index');
                Route::get('/export-csv', [DepartmentController::class, 'exportCsv'])->name('export-csv');
                Route::get('/export-xlsx', [DepartmentController::class, 'exportXlsx'])->name('export-xlsx');
                Route::get('/export-docx', [DepartmentController::class, 'exportDocx'])->name('export-docx');
                Route::post('/import-csv', [DepartmentController::class, 'importCsv'])->name('import-csv');
                Route::post('/import-confirm', [DepartmentController::class, 'confirmImport'])->name('import-confirm');
                Route::get('/create', [DepartmentController::class, 'create'])->name('create');
                Route::post('/', [DepartmentController::class, 'store'])->name('store');
                Route::get('/{department}/edit', [DepartmentController::class, 'edit'])->name('edit');
                Route::put('/{department}', [DepartmentController::class, 'update'])->name('update');
                Route::post('/{department}/toggle', [DepartmentController::class, 'toggle'])->name('toggle');
                Route::delete('/{department}', [DepartmentController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('locations')->name('locations.')->group(function (): void {
                Route::get('/', [LocationController::class, 'index'])->name('index');
                Route::get('/export-csv', [LocationController::class, 'exportCsv'])->name('export-csv');
                Route::get('/export-xlsx', [LocationController::class, 'exportXlsx'])->name('export-xlsx');
                Route::get('/export-docx', [LocationController::class, 'exportDocx'])->name('export-docx');
                Route::post('/import-csv', [LocationController::class, 'importCsv'])->name('import-csv');
                Route::post('/import-confirm', [LocationController::class, 'confirmImport'])->name('import-confirm');
                Route::get('/create', [LocationController::class, 'create'])->name('create');
                Route::post('/', [LocationController::class, 'store'])->name('store');
                Route::get('/{location}/edit', [LocationController::class, 'edit'])->name('edit');
                Route::put('/{location}', [LocationController::class, 'update'])->name('update');
                Route::post('/{location}/toggle', [LocationController::class, 'toggle'])->name('toggle');
                Route::delete('/{location}', [LocationController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('suppliers')->name('suppliers.')->group(function (): void {
                Route::get('/', [SupplierController::class, 'index'])->name('index');
                Route::get('/export-csv', [SupplierController::class, 'exportCsv'])->name('export-csv');
                Route::get('/export-xlsx', [SupplierController::class, 'exportXlsx'])->name('export-xlsx');
                Route::get('/export-docx', [SupplierController::class, 'exportDocx'])->name('export-docx');
                Route::post('/import-csv', [SupplierController::class, 'importCsv'])->name('import-csv');
                Route::post('/import-confirm', [SupplierController::class, 'confirmImport'])->name('import-confirm');
                Route::get('/create', [SupplierController::class, 'create'])->name('create');
                Route::post('/', [SupplierController::class, 'store'])->name('store');
                Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])->name('edit');
                Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
                Route::post('/{supplier}/toggle', [SupplierController::class, 'toggle'])->name('toggle');
                Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->name('destroy');
            });
        });

        Route::middleware('permission:users.manage')->prefix('users')->name('users.')->group(function (): void {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/create', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::post('/{user}/toggle', [UserController::class, 'toggle'])->name('toggle');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('permission:roles.manage')->prefix('roles')->name('roles.')->group(function (): void {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::get('/create', [RoleController::class, 'create'])->name('create');
            Route::post('/', [RoleController::class, 'store'])->name('store');
            Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
            Route::put('/{role}', [RoleController::class, 'update'])->name('update');
            Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('permission:audit_logs.view')->group(function (): void {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('/audit-logs/export-csv', [AuditLogController::class, 'exportCsv'])->name('audit-logs.export-csv');
            Route::get('/audit-logs/export-xlsx', [AuditLogController::class, 'exportXlsx'])->name('audit-logs.export-xlsx');
            Route::get('/audit-logs/export-docx', [AuditLogController::class, 'exportDocx'])->name('audit-logs.export-docx');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Phase 3: IT Operations & Diagnostic Tools
    | (Script Library .bat, Diagnostic Reports & Panduan Gejala)
    |--------------------------------------------------------------------------
    */
    Route::prefix('operations')->name('operations.')->middleware('permission:scripts.view')->group(function (): void {
        Route::get('/', [ScriptController::class, 'index'])->name('index');
        Route::get('/export-zip', [ScriptController::class, 'exportZip'])->name('export-zip');
        Route::get('/troubleshoot', TroubleshootController::class)->name('troubleshoot');

        Route::prefix('scripts')->name('scripts.')->group(function (): void {
            Route::middleware('permission:scripts.manage')->group(function (): void {
                Route::get('/create', [ScriptController::class, 'create'])->name('create');
                Route::post('/', [ScriptController::class, 'store'])->name('store');
                Route::get('/{script}/edit', [ScriptController::class, 'edit'])->name('edit');
                Route::put('/{script}', [ScriptController::class, 'update'])->name('update');
                Route::delete('/{script}', [ScriptController::class, 'destroy'])->name('destroy');
                Route::post('/{script}/pin', [ScriptController::class, 'togglePin'])->name('pin');
            });

            Route::get('/{script}', [ScriptController::class, 'show'])->name('show');
            Route::get('/{script}/download', [ScriptController::class, 'download'])->name('download');
        });

        Route::prefix('reports')->name('reports.')->group(function (): void {
            Route::get('/', [DiagnosticReportController::class, 'index'])->name('index');
            Route::get('/export-csv', [DiagnosticReportController::class, 'exportCsv'])->name('export-csv');
            Route::get('/export-xlsx', [DiagnosticReportController::class, 'exportXlsx'])->name('export-xlsx');
            Route::get('/export-docx', [DiagnosticReportController::class, 'exportDocx'])->name('export-docx');
            Route::post('/import', [DiagnosticReportController::class, 'import'])->middleware('permission:scripts.manage')->name('import');
            Route::post('/import/confirm', [DiagnosticReportController::class, 'confirmImport'])->middleware('permission:scripts.manage')->name('import.confirm');

            Route::middleware('permission:scripts.manage')->group(function (): void {
                Route::get('/create', [DiagnosticReportController::class, 'create'])->name('create');
                Route::post('/', [DiagnosticReportController::class, 'store'])->name('store');
                Route::get('/{report}/edit', [DiagnosticReportController::class, 'edit'])->name('edit');
                Route::put('/{report}', [DiagnosticReportController::class, 'update'])->name('update');
                Route::delete('/{report}', [DiagnosticReportController::class, 'destroy'])->name('destroy');
            });

            Route::get('/{report}', [DiagnosticReportController::class, 'show'])->name('show');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Phase 4: Documentation & Reporting
    | (Knowledge Base, SOP, Activity Report & Monthly Report)
    |--------------------------------------------------------------------------
    */
    Route::prefix('documentation')->name('documentation.')->middleware('permission:docs.view')->group(function (): void {
        Route::get('/', [DocumentController::class, 'indexKb'])->name('index');
        Route::get('/sop', [DocumentController::class, 'indexSop'])->name('sop');
        Route::get('/monthly-report', [MonthlyReportController::class, '__invoke'])->name('monthly-report');
        Route::get('/monthly-report/export-xlsx', [MonthlyReportController::class, 'exportXlsx'])->name('monthly-report.export-xlsx');
        Route::get('/monthly-report/export-docx', [MonthlyReportController::class, 'exportDocx'])->name('monthly-report.export-docx');

        Route::prefix('documents')->name('documents.')->group(function (): void {
            Route::get('/export-csv', [DocumentController::class, 'exportCsv'])->name('export-csv');
            Route::get('/export-xlsx', [DocumentController::class, 'exportXlsx'])->name('export-xlsx');
            Route::get('/export-docx', [DocumentController::class, 'exportDocx'])->name('export-docx');
            Route::middleware('permission:docs.manage')->group(function (): void {
                Route::get('/create', [DocumentController::class, 'create'])->name('create');
                Route::post('/', [DocumentController::class, 'store'])->name('store');
                Route::get('/{document}/edit', [DocumentController::class, 'edit'])->name('edit');
                Route::put('/{document}', [DocumentController::class, 'update'])->name('update');
                Route::delete('/{document}', [DocumentController::class, 'destroy'])->name('destroy');
            });

            Route::get('/{document}', [DocumentController::class, 'show'])->name('show');
        });

        Route::prefix('activities')->name('activities.')->group(function (): void {
            Route::get('/', [ActivityReportController::class, 'index'])->name('index');
            Route::get('/export-csv', [ActivityReportController::class, 'exportCsv'])->name('export-csv');
            Route::get('/export-xlsx', [ActivityReportController::class, 'exportXlsx'])->name('export-xlsx');
            Route::get('/export-docx', [ActivityReportController::class, 'exportDocx'])->name('export-docx');
            Route::post('/import', [ActivityReportController::class, 'import'])->middleware('permission:docs.manage')->name('import');
            Route::post('/import/confirm', [ActivityReportController::class, 'confirmImport'])->middleware('permission:docs.manage')->name('import.confirm');

            Route::middleware('permission:docs.manage')->group(function (): void {
                Route::get('/create', [ActivityReportController::class, 'create'])->name('create');
                Route::post('/', [ActivityReportController::class, 'store'])->name('store');
                Route::get('/{activity}/edit', [ActivityReportController::class, 'edit'])->name('edit');
                Route::put('/{activity}', [ActivityReportController::class, 'update'])->name('update');
                Route::delete('/{activity}', [ActivityReportController::class, 'destroy'])->name('destroy');
            });

            Route::get('/{activity}', [ActivityReportController::class, 'show'])->name('show');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Phase 5: IT Utilities
    | (Kalkulator Jaringan/Storage/RAID, Generator, Referensi Cepat & Katalog)
    |--------------------------------------------------------------------------
    */
    Route::prefix('utilities')->name('utilities.')->middleware('permission:utilities.view')->group(function (): void {
        Route::get('/', [UtilityController::class, 'calculators'])->name('index');
        Route::get('/reference', [UtilityController::class, 'reference'])->name('reference');

        Route::prefix('catalog')->name('catalog.')->group(function (): void {
            Route::get('/', [ExternalToolController::class, 'index'])->name('index');
            Route::get('/export-csv', [ExternalToolController::class, 'exportCsv'])->name('export-csv');
            Route::get('/export-xlsx', [ExternalToolController::class, 'exportXlsx'])->name('export-xlsx');
            Route::get('/export-docx', [ExternalToolController::class, 'exportDocx'])->name('export-docx');

            Route::middleware('permission:utilities.manage')->group(function (): void {
                Route::get('/create', [ExternalToolController::class, 'create'])->name('create');
                Route::post('/', [ExternalToolController::class, 'store'])->name('store');
                Route::get('/{tool}/edit', [ExternalToolController::class, 'edit'])->name('edit');
                Route::put('/{tool}', [ExternalToolController::class, 'update'])->name('update');
                Route::delete('/{tool}', [ExternalToolController::class, 'destroy'])->name('destroy');
            });
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Phase 6: Procurement Management
    | (Purchase Request, Persetujuan Supervisor IT, Purchasing, Notifikasi, Laporan & Log)
    |--------------------------------------------------------------------------
    */
    Route::prefix('procurement')->name('procurement.')->middleware('permission:procurement.view')->group(function (): void {
        Route::get('/', [PurchaseRequestController::class, 'index'])->name('index');
        Route::get('/export-csv', [PurchaseRequestController::class, 'exportCsv'])->name('export-csv');
        Route::get('/export-xlsx', [PurchaseRequestController::class, 'exportXlsx'])->name('export-xlsx');
        Route::get('/export-docx', [PurchaseRequestController::class, 'exportDocx'])->name('export-docx');
        Route::post('/import', [PurchaseRequestController::class, 'import'])->middleware('permission:procurement.create')->name('import');
        Route::post('/import/confirm', [PurchaseRequestController::class, 'confirmImport'])->middleware('permission:procurement.create')->name('import.confirm');
        Route::get('/reports', ProcurementReportController::class)->name('reports');
        Route::get('/reports/export-xlsx', [ProcurementReportController::class, 'exportXlsx'])->name('reports.export-xlsx');
        Route::get('/reports/export-docx', [ProcurementReportController::class, 'exportDocx'])->name('reports.export-docx');
        Route::get('/reports/export-csv', [ProcurementReportController::class, 'exportCsv'])->name('reports.export-csv');
        Route::get('/activities', ProcurementActivityController::class)->name('activities');
        Route::get('/activities/export-csv', [ProcurementActivityController::class, 'exportCsv'])->name('activities.export-csv');
        Route::get('/activities/export-xlsx', [ProcurementActivityController::class, 'exportXlsx'])->name('activities.export-xlsx');
        Route::get('/activities/export-docx', [ProcurementActivityController::class, 'exportDocx'])->name('activities.export-docx');

        Route::middleware('permission:procurement.approve')->group(function (): void {
            Route::get('/approvals', [PurchaseRequestController::class, 'approvals'])->name('approvals');
        });

        Route::prefix('handovers')->name('handovers.')->group(function (): void {
            Route::get('/', [ProcurementHandoverController::class, 'index'])->name('index');
            Route::get('/export-csv', [ProcurementHandoverController::class, 'exportCsv'])->name('export-csv');
            Route::get('/export-xlsx', [ProcurementHandoverController::class, 'exportXlsx'])->name('export-xlsx');
            Route::get('/export-docx', [ProcurementHandoverController::class, 'exportDocx'])->name('export-docx');

            Route::middleware('permission:procurement.process')->group(function (): void {
                Route::get('/create', [ProcurementHandoverController::class, 'create'])->name('create');
                Route::post('/', [ProcurementHandoverController::class, 'store'])->name('store');
                Route::get('/{handover}/edit', [ProcurementHandoverController::class, 'edit'])->name('edit');
                Route::put('/{handover}', [ProcurementHandoverController::class, 'update'])->name('update');
                Route::delete('/{handover}', [ProcurementHandoverController::class, 'destroy'])->name('destroy');
            });

            Route::get('/{handover}', [ProcurementHandoverController::class, 'show'])->name('show');
        });

        Route::prefix('notifications')->name('notifications.')->group(function (): void {
            Route::get('/', [ProcurementNotificationController::class, 'index'])->name('index');
            Route::post('/read-all', [ProcurementNotificationController::class, 'markAllRead'])->name('read-all');
            Route::post('/{notification}/open', [ProcurementNotificationController::class, 'open'])->name('open');
        });

        Route::prefix('requests')->name('requests.')->group(function (): void {
            Route::middleware('permission:procurement.create')->group(function (): void {
                Route::get('/create', [PurchaseRequestController::class, 'create'])->name('create');
                Route::post('/', [PurchaseRequestController::class, 'store'])->name('store');
                Route::get('/{purchaseRequest}/edit', [PurchaseRequestController::class, 'edit'])->name('edit');
                Route::put('/{purchaseRequest}', [PurchaseRequestController::class, 'update'])->name('update');
                Route::post('/{purchaseRequest}/submit', [PurchaseRequestController::class, 'submit'])->name('submit');
                Route::delete('/{purchaseRequest}', [PurchaseRequestController::class, 'destroy'])->name('destroy');
            });

            Route::post('/{purchaseRequest}/cancel', [PurchaseRequestController::class, 'cancel'])->name('cancel');

            Route::middleware('permission:procurement.approve')->group(function (): void {
                Route::post('/{purchaseRequest}/decide', [PurchaseRequestController::class, 'decide'])->name('decide');
            });

            Route::middleware('permission:procurement.process')->group(function (): void {
                Route::put('/{purchaseRequest}/purchasing', [PurchaseRequestController::class, 'updatePurchasing'])->name('purchasing');
            });

            Route::get('/{purchaseRequest}', [PurchaseRequestController::class, 'show'])->name('show');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Phase 7: IT Asset Management (ITAM) Integration (Shared Database it_platform)
    |--------------------------------------------------------------------------
    */
    Route::prefix('itam')->name('itam.')->middleware('permission:itam.view')->group(function (): void {
        Route::get('/', [ItamAssetController::class, 'index'])->name('index');
        Route::get('/export-csv', [ItamAssetController::class, 'exportCsv'])->name('export-csv');
        Route::get('/export-xlsx', [ItamAssetController::class, 'exportXlsx'])->name('export-xlsx');
        Route::get('/export-docx', [ItamAssetController::class, 'exportDocx'])->name('export-docx');
        Route::get('/sso', [ItamAssetController::class, 'sso'])->name('sso');
        Route::get('/{asset}', [ItamAssetController::class, 'show'])->name('show');
    });

    Route::get('/directory', RemoteDirectoryController::class)
        ->middleware('permission:itam.view')
        ->name('directory');
    Route::get('/directory/export-csv', [RemoteDirectoryController::class, 'exportCsv'])
        ->middleware('permission:itam.view')
        ->name('directory.export-csv');
    Route::get('/directory/export-xlsx', [RemoteDirectoryController::class, 'exportXlsx'])
        ->middleware('permission:itam.view')
        ->name('directory.export-xlsx');
    Route::get('/directory/export-docx', [RemoteDirectoryController::class, 'exportDocx'])
        ->middleware('permission:itam.view')
        ->name('directory.export-docx');
});
