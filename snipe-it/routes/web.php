<?php

use App\Http\Controllers\ActionlogController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ToolkitSsoController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BastToolsController;
use App\Http\Controllers\BulkCategoriesController;
use App\Http\Controllers\BulkCompaniesController;
use App\Http\Controllers\BulkDepartmentsController;
use App\Http\Controllers\BulkMaintenanceTypesController;
use App\Http\Controllers\BulkManufacturersController;
use App\Http\Controllers\BulkStatuslabelsController;
use App\Http\Controllers\BulkSuppliersController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\CompaniesController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentsController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\ItamMasterDataController;
use App\Http\Controllers\MaintenanceTypesController;
use App\Http\Controllers\ManufacturersController;
use App\Http\Controllers\ModalController;
use App\Http\Controllers\NotesController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\RemoteDirectoryController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SmartImportController;
use App\Http\Controllers\StatuslabelsController;
use App\Http\Controllers\StorageProxyController;
use App\Http\Controllers\SuppliersController;
use App\Http\Controllers\UploadedFilesController;
use App\Livewire\Importer;
use App\Models\MaintenanceType;
use Illuminate\Support\Facades\Route;
use Tabuna\Breadcrumbs\Trail;

Route::group(['middleware' => 'auth'], function () {
    Route::get('directory', [RemoteDirectoryController::class, 'index'])->name('directory.index');
    Route::get('directory/export-csv', [RemoteDirectoryController::class, 'exportCsv'])->name('directory.export-csv');
    Route::get('directory/export-xlsx', [RemoteDirectoryController::class, 'exportXlsx'])->name('directory.export-xlsx');
    Route::get('directory/export-docx', [RemoteDirectoryController::class, 'exportDocx'])->name('directory.export-docx');
    Route::get('tools/generator', [BastToolsController::class, 'generator'])->name('tools.generator');
    Route::get('tools/bast', [BastToolsController::class, 'bastIndex'])->name('tools.bast.index');
    Route::get('tools/bast/export-csv', [BastToolsController::class, 'bastExportCsv'])->name('tools.bast.export-csv');
    Route::get('tools/bast/export-xlsx', [BastToolsController::class, 'bastExportXlsx'])->name('tools.bast.export-xlsx');
    Route::get('tools/bast/export-docx', [BastToolsController::class, 'bastExportDocx'])->name('tools.bast.export-docx');
    Route::get('tools/bast/create', [BastToolsController::class, 'bastCreate'])->name('tools.bast.create');
    Route::post('tools/bast', [BastToolsController::class, 'bastStore'])->name('tools.bast.store');
    Route::get('tools/bast/editor', [BastToolsController::class, 'bastEditor'])->name('tools.bast.editor');
    Route::get('tools/bast/{id}/edit', [BastToolsController::class, 'bastEdit'])->whereNumber('id')->name('tools.bast.edit');
    Route::put('tools/bast/{id}', [BastToolsController::class, 'bastUpdate'])->whereNumber('id')->name('tools.bast.update');
    Route::delete('tools/bast/{id}', [BastToolsController::class, 'bastDestroy'])->whereNumber('id')->name('tools.bast.destroy');

    Route::get('tools/import', [SmartImportController::class, 'index'])->name('tools.smart-import.index');
    Route::get('tools/import/template', [SmartImportController::class, 'template'])->name('tools.smart-import.template');
    Route::post('tools/import/analyze', [SmartImportController::class, 'analyze'])->name('tools.smart-import.analyze');
    Route::post('tools/import/preview', [SmartImportController::class, 'preview'])->name('tools.smart-import.preview');
    Route::post('tools/import/commit', [SmartImportController::class, 'commit'])->name('tools.smart-import.commit');

    /*
    * Companies
    */
    Route::resource('companies', CompaniesController::class, [
        'parameters' => ['company' => 'company_id'],
    ]);

    Route::post('companies/bulk/delete', [BulkCompaniesController::class, 'destroy'])->name('companies.bulk.delete');

    /*
    * Categories
    */
    Route::post('categories/request', [CategoriesController::class, 'storeRequest'])->name('categories.request.store');
    Route::post('categories/{category}/toggle-active', [CategoriesController::class, 'toggleActive'])->name('categories.toggle_active');
    Route::post('categories/{category}/approve', [CategoriesController::class, 'approveRequest'])->name('categories.approve');
    Route::post('categories/{category}/reject', [CategoriesController::class, 'rejectRequest'])->name('categories.reject');

    Route::resource('categories', CategoriesController::class, [
        'parameters' => ['category' => 'category_id'],
    ]);

    Route::post('categories/bulk/delete', [BulkCategoriesController::class, 'destroy'])->name('categories.bulk.delete');

    Route::post('categories/bulk/edit', [BulkCategoriesController::class, 'edit'])
        ->name('categories.bulk.edit')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('categories.index', route('categories.index'))
            ->push(trans('general.bulk_edit'), route('categories.index')));

    Route::post('categories/bulk/save', [BulkCategoriesController::class, 'update'])->name('categories.bulk.save');

    /*
    * Manufacturers
    */
    Route::group(['prefix' => 'manufacturers', 'middleware' => ['auth']], function () {
        Route::post('{manufacturers_id}/restore', [ManufacturersController::class, 'restore'])->name('restore/manufacturer');
        Route::post('seed', [ManufacturersController::class, 'seed'])->name('manufacturers.seed');
    });

    Route::resource('manufacturers', ManufacturersController::class);

    Route::post('manufacturers/bulk/delete', [BulkManufacturersController::class, 'destroy'])->name('manufacturers.bulk.delete');

    /*
    * Suppliers
    */
    Route::resource('suppliers', SuppliersController::class);

    Route::post('suppliers/bulk/delete', [BulkSuppliersController::class, 'destroy'])->name('suppliers.bulk.delete');

    /*
    * Maintenance Types
    */
    Route::get('maintenance-types', [MaintenanceTypesController::class, 'index'])
        ->name('maintenance-types.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('maintenances.index')
            ->push(trans('admin/maintenance_types/general.maintenance_types'), route('maintenance-types.index'))
        );

    Route::get('maintenance-types/create', [MaintenanceTypesController::class, 'create'])
        ->name('maintenance-types.create')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('maintenance-types.index')
            ->push(trans('admin/maintenance_types/general.create'))
        );

    Route::post('maintenance-types', [MaintenanceTypesController::class, 'store'])
        ->name('maintenance-types.store');

    Route::get('maintenance-types/{maintenance_type}', [MaintenanceTypesController::class, 'show'])
        ->name('maintenance-types.show')
        ->breadcrumbs(fn (Trail $trail, MaintenanceType $maintenanceType) => $trail->parent('maintenance-types.index')
            ->push($maintenanceType->name, route('maintenance-types.show', $maintenanceType))
        );

    Route::get('maintenance-types/{maintenance_type}/edit', [MaintenanceTypesController::class, 'edit'])
        ->name('maintenance-types.edit')
        ->breadcrumbs(fn (Trail $trail, MaintenanceType $maintenanceType) => $trail->parent('maintenance-types.show', $maintenanceType)
            ->push(trans('admin/maintenance_types/general.update'))
        );

    Route::put('maintenance-types/{maintenance_type}', [MaintenanceTypesController::class, 'update'])
        ->name('maintenance-types.update');

    Route::patch('maintenance-types/{maintenance_type}', [MaintenanceTypesController::class, 'update']);

    Route::delete('maintenance-types/{maintenance_type}', [MaintenanceTypesController::class, 'destroy'])
        ->name('maintenance-types.destroy');

    Route::post('maintenance-types/bulk/delete', [BulkMaintenanceTypesController::class, 'destroy'])
        ->name('maintenance-types.bulk.delete');

    /*
    * Status Labels
    */
    Route::resource('statuslabels', StatuslabelsController::class);

    Route::post('statuslabels/bulk/delete', [BulkStatuslabelsController::class, 'destroy'])->name('statuslabels.bulk.delete');

    /*
    * Departments
    */
    Route::resource('departments', DepartmentsController::class);

    Route::post('departments/bulk/delete', [BulkDepartmentsController::class, 'destroy'])->name('departments.bulk.delete');
});

/*
|--------------------------------------------------------------------------
| Re-Usable Modal Dialog routes.
|--------------------------------------------------------------------------
*/
Route::group(['middleware' => 'auth', 'prefix' => 'modals'], function () {
    Route::get('{type}/{itemId?}', [ModalController::class, 'show'])->name('modal.show');
});

/*
|--------------------------------------------------------------------------
| Log Routes
|--------------------------------------------------------------------------
*/
Route::group(['middleware' => 'auth'], function () {
    Route::get(
        'display-sig/{filename}',
        [ActionlogController::class, 'displaySig']
    )->name('log.signature.view');
    Route::get(
        'stored-eula-file/{filename}',
        [ActionlogController::class, 'getStoredEula']
    )->name('log.storedeula.download');
});

/*
|--------------------------------------------------------------------------
| Admin Settings Routes
|--------------------------------------------------------------------------
*/
Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'authorize:superuser']], function () {

    Route::get('settings', [SettingsController::class, 'getSettings'])
        ->name('settings.general.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('settings.index')
            ->push(trans('admin/settings/general.general_title'), route('settings.general.index')));

    Route::post('settings', [SettingsController::class, 'postSettings'])
        ->name('settings.general.save');

    Route::get('settings/location-scoping-report.csv', [SettingsController::class, 'downloadLocationScopingReport'])
        ->name('settings.general.location_scoping_report');

    Route::get('branding', [SettingsController::class, 'getBranding'])
        ->name('settings.branding.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('settings.index')
            ->push(trans('admin/settings/general.branding_title'), route('settings.branding.index')));

    Route::post('branding', [SettingsController::class, 'postBranding'])
        ->name('settings.branding.save');

    Route::get('localization', [SettingsController::class, 'getLocalization'])
        ->name('settings.localization.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('settings.index')
            ->push(trans('admin/settings/general.localization_title'), route('settings.localization.index')));

    Route::post('localization', [SettingsController::class, 'postLocalization'])
        ->name('settings.localization.save');

    Route::get('notifications', [SettingsController::class, 'getAlerts'])
        ->name('settings.alerts.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('settings.index')
            ->push(trans('admin/settings/general.alert_title'), route('settings.alerts.index')));

    Route::post('notifications', [SettingsController::class, 'postAlerts'])
        ->name('settings.alerts.save');

    Route::get('integrations', [SettingsController::class, 'getIntegrations'])
        ->name('settings.integrations.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('settings.index')
            ->push(trans('admin/settings/general.webhook_title'), route('settings.integrations.index')));

    Route::get('asset_tags', [SettingsController::class, 'getAssetTags'])
        ->name('settings.asset_tags.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('settings.index')
            ->push(trans('admin/settings/general.asset_tag_title'), route('settings.asset_tags.index')));

    Route::post('asset_tags', [SettingsController::class, 'postAssetTags'])
        ->name('settings.asset_tags.save');

    Route::get('purge', [SettingsController::class, 'getPurge'])
        ->name('settings.purge.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('settings.index')
            ->push(trans('admin/settings/general.purge'), route('settings.purge.index')));

    Route::post('purge', [SettingsController::class, 'postPurge'])
        ->name('settings.purge.save');

    // Backups
    Route::group(['prefix' => 'backups', 'middleware' => 'auth'], function () {
        Route::get('download/{filename}',
            [SettingsController::class, 'downloadFile'])->name('settings.backups.download');

        Route::delete('delete/{filename}',
            [SettingsController::class, 'deleteFile'])->name('settings.backups.destroy');

        Route::post('/',
            [SettingsController::class, 'postBackups']
        )->name('settings.backups.create');

        Route::post('/restore/{filename}',
            [SettingsController::class, 'postRestore']
        )->name('settings.backups.restore');

        Route::post('/upload',
            [SettingsController::class, 'postUploadBackup']
        )->name('settings.backups.upload');

        Route::get('/restore/{filename?}', function () {
            return redirect(route('settings.backups.index'));
        });

        Route::get('/', [SettingsController::class, 'getBackups'])
            ->name('settings.backups.index')
            ->breadcrumbs(fn (Trail $trail) => $trail->parent('settings.index')
                ->push(trans('admin/settings/general.backups'), route('settings.backups.index')));
    });

    Route::get('/', [SettingsController::class, 'index'])
        ->name('settings.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('home')
            ->push(trans('general.admin'), route('settings.index')));
});

/*
|--------------------------------------------------------------------------
| Importer Routes
|--------------------------------------------------------------------------
*/
Route::group(['prefix' => 'import', 'middleware' => ['auth']], function () {

    Route::get('download/{import}',
        [
            UploadedFilesController::class,
            'downloadImport',
        ]
    )->name('imports.download');

    Route::livewire('/', Importer::class)
        ->middleware('auth')
        ->name('imports.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('home')
            ->push(trans('general.import'), route('imports.index')));
});

/*
|--------------------------------------------------------------------------
| Sidebar Preferences & Notes
|--------------------------------------------------------------------------
*/
Route::group(['prefix' => 'account', 'middleware' => ['auth']], function () {
    Route::get('menu', [ProfileController::class, 'getMenuState'])
        ->name('account.menuprefs');
});

Route::group(['middleware' => ['auth']], function () {
    Route::post('notes', [NotesController::class, 'store'])->name('notes.store');
});

/*
|--------------------------------------------------------------------------
| Local Auth Routes (sementara hingga integrasi SSO Aplikasi Induk)
|--------------------------------------------------------------------------
*/
Route::get('auth/signin', [LoginController::class, 'legacyAuthRedirect']);

Route::group(['middleware' => 'web'], function () {
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login']);

    Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])
        ->name('password.email')->middleware('throttle:forgotten_password');
    Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])
        ->name('password.request')->middleware('throttle:forgotten_password');
    Route::post('password/reset', [ResetPasswordController::class, 'reset'])
        ->name('password.update')->middleware('throttle:forgotten_password');
    Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])
        ->name('password.reset');

    Route::get('logout', [LoginController::class, 'logout'])->name('logout.get');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout.post');

    /**
     * QR Code routes
     */
    Route::get('{object_type}/{id}/qr_code', [QrCodeController::class, 'show'])
        ->name('qr_code/common')
        ->middleware('auth')
        ->where(['object_type' => 'accessories|assets|hardware|licenses|locations|models|companies|components|consumables|users']);

    /**
     * Uploaded files routes
     */
    Route::get('{object_type}/{id}/files/{file_id}', [UploadedFilesController::class, 'show'])
        ->name('ui.files.show')
        ->where(['object_type' => 'assets|audits|maintenances|hardware|models|users|locations|accessories|consumables|licenses|suppliers|components|companies|departments']);

    Route::post('{object_type}/{id}/files', [UploadedFilesController::class, 'store'])
        ->name('ui.files.store')
        ->where(['object_type' => 'assets|audits|maintenances|hardware|models|users|locations|accessories|consumables|licenses|suppliers|components|companies|departments']);

    Route::delete('{object_type}/{id}/files/{file_id}/delete', [UploadedFilesController::class, 'destroy'])
        ->name('ui.files.destroy')
        ->where(['object_type' => 'assets|maintenances|hardware|models|users|locations|accessories|consumables|licenses|suppliers|components|companies|departments']);
});

Route::get('storage-proxy/{path}', [StorageProxyController::class, 'show'])
    ->where('path', '.*')
    ->name('storage-proxy');

Route::withoutMiddleware(['web'])->get('/health', [HealthController::class, 'get'])->name('health');

Route::middleware(['auth'])->get('/itam/master-data', [ItamMasterDataController::class, 'index'])
    ->name('itam.master-data');

Route::get('/toolkit-sso', ToolkitSsoController::class)->name('toolkit.sso');

Route::middleware(['auth'])->get('/', [DashboardController::class, 'index'])
    ->name('home')
    ->breadcrumbs(fn (Trail $trail) => $trail->push('Home', route('home')));
