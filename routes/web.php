<?php

use App\Http\Controllers\AllocationController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemImportController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\LoggerAssignmentController;
use App\Http\Controllers\MqmsComponentImportController;
use App\Http\Controllers\MqmsProjectImportController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectImportController;
use App\Http\Controllers\PublicDashboardController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TestMqmsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ApiCredentialController;
use App\Http\Controllers\McpTokenController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\ItemTypeController;
use App\Http\Controllers\LedgerDiscrepancyController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehouseImportController;
use App\Http\Controllers\StockLevelRegistryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/test-mqms-projects', [TestMqmsController::class, 'projects']);

Route::get('/public/dashboard/{token}', [PublicDashboardController::class, 'show'])->name('public.warehouse.dashboard');
Route::get('/public/items/{item}/stock', [PublicDashboardController::class, 'getStock'])->name('public.items.stock');

Auth::routes(['register' => false, 'reset' => false]);

Route::middleware(['auth'])->group(function () {
    Route::post('/chunk-upload', [\App\Http\Controllers\ChunkUploadController::class, 'upload'])->name('chunk.upload');
    Route::get('/temp-preview/{filename}', [\App\Http\Controllers\ChunkUploadController::class, 'preview'])->name('temp.preview');
    Route::get('/password/change', [ChangePasswordController::class, 'showChangeForm'])->name('password.change');
    Route::post('/password/change', [ChangePasswordController::class, 'updatePassword'])->name('password.change.update');

    Route::get('/home', [DashboardController::class, 'index'])->name('home');
    Route::get('/search', [SearchController::class, 'index'])->name('global.search');

    // Reports Routes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Reports\ReportIndexController::class, 'index'])->name('index');
        Route::get('/project-allocation-summary', [\App\Http\Controllers\Reports\ProjectAllocationSummaryController::class, 'index'])->name('project-allocation-summary');
        Route::get('/project-allocation-summary/details', [\App\Http\Controllers\Reports\ProjectAllocationSummaryController::class, 'details'])->name('project-allocation-summary.details');
        Route::get('/project-allocation-summary/print', [\App\Http\Controllers\Reports\ProjectAllocationSummaryController::class, 'print'])->name('project-allocation-summary.print');
        Route::get('/unreturned-assets', [\App\Http\Controllers\Reports\UnreturnedAssetsReportController::class, 'index'])->name('unreturned-assets');
        Route::get('/unreturned-assets/print', [\App\Http\Controllers\Reports\UnreturnedAssetsReportController::class, 'print'])->name('unreturned-assets.print');
    });
    Route::get('/warehouses/{warehouse}/dashboard', [DashboardController::class, 'warehouseDashboard'])
        ->name('logger.warehouse.dashboard')
        ->middleware('viewer_access');
    Route::get('/warehouses/{warehouse}/inventory/print', [DashboardController::class, 'printInventory'])
        ->name('logger.warehouse.inventory.print')
        ->middleware('viewer_access');
    Route::get('/logger/rules', [DashboardController::class, 'loggerRules'])
        ->name('logger.rules')
        ->middleware('viewer_access');
    Route::get('/logger/warehouses/explore', [DashboardController::class, 'exploreWarehouses'])
        ->name('logger.warehouses.explore')
        ->middleware('viewer_access');
    Route::get('/logger/items/create', [ItemController::class, 'loggerCreate'])
        ->name('logger.items.create')
        ->middleware('logger');
    Route::post('/logger/items', [ItemController::class, 'loggerStore'])
        ->name('logger.items.store')
        ->middleware('logger');
    Route::get('/logger/warehouses/{parentWarehouse}/sub-warehouses/create', [DashboardController::class, 'createSubWarehouse'])
        ->name('logger.sub-warehouses.create')
        ->middleware('logger');
    Route::post('/logger/warehouses/{parentWarehouse}/sub-warehouses', [DashboardController::class, 'storeSubWarehouse'])
        ->name('logger.sub-warehouses.store')
        ->middleware('logger');

    Route::get('items/print', [ItemController::class, 'printAll'])->name('items.print');
    Route::get('items/assets', [ItemController::class, 'assets'])->name('items.assets');
    Route::patch('items/{item}/status', [ItemController::class, 'updateStatus'])->name('items.update-status');
    Route::get('items/{item}/stock', [ItemController::class, 'getStock'])->name('items.stock');

    // Shared routes (mostly read-only for loggers, full for others)
    Route::get('ledgers/allocations-by-warehouse', [LedgerController::class, 'getAllocationsByWarehouse'])->name('ledgers.allocations_by_warehouse');
    Route::get('ledgers/warehouse/{warehouse}/item/{item}', [LedgerController::class, 'itemHistory'])->name('ledgers.item_history');
    Route::get('ledgers/warehouse/{warehouse}/item/{item}/print', [LedgerController::class, 'printItemHistory'])->name('ledgers.item_history.print');
    Route::delete('ledgers/bulk-destroy', [LedgerController::class, 'bulkDestroy'])->name('ledgers.bulk_destroy')->middleware('admin');
    Route::post('ledgers/{ledger}/swap', [LedgerController::class, 'swap'])->name('ledgers.swap')->middleware('admin');
    Route::resource('ledgers', LedgerController::class);

    // Admin only routes
    Route::middleware(['admin'])->group(function () {
        // Bulk Project Import
        Route::get('projects/bulk-import', [ProjectImportController::class, 'showUploadForm'])->name('projects.import.form');
        Route::get('projects/bulk-import/template', [ProjectImportController::class, 'downloadTemplate'])->name('projects.import.template');
        Route::post('projects/bulk-import/preview', [ProjectImportController::class, 'preview'])->name('projects.import.preview');
        Route::post('projects/bulk-import/store', [ProjectImportController::class, 'store'])->name('projects.import.store');

        // MQMS Project Import
        Route::get('projects/mqms-import/preview', [MqmsProjectImportController::class, 'preview'])->name('projects.mqms-import.preview');
        Route::post('projects/mqms-import/store', [MqmsProjectImportController::class, 'store'])->name('projects.mqms-import.store');

        Route::resource('projects', ProjectController::class);
        Route::post('warehouses/{warehouse}/loggers', [WarehouseController::class, 'assignLogger'])->name('warehouses.loggers.assign');
        Route::delete('warehouses/{warehouse}/loggers/{logger}', [WarehouseController::class, 'removeLogger'])->name('warehouses.loggers.remove');
        Route::post('warehouses/{warehouse}/public-token/generate', [WarehouseController::class, 'generatePublicToken'])->name('warehouses.public_token.generate');
        Route::post('warehouses/{warehouse}/public-token/revoke', [WarehouseController::class, 'revokePublicToken'])->name('warehouses.public_token.revoke');

        // Bulk Warehouse Import
        Route::get('warehouses/bulk-import', [WarehouseImportController::class, 'showUploadForm'])->name('warehouses.import.form');
        Route::get('warehouses/bulk-import/template', [WarehouseImportController::class, 'downloadTemplate'])->name('warehouses.import.template');
        Route::post('warehouses/bulk-import/preview', [WarehouseImportController::class, 'preview'])->name('warehouses.import.preview');
        Route::post('warehouses/bulk-import/store', [WarehouseImportController::class, 'store'])->name('warehouses.import.store');

        Route::resource('warehouses', WarehouseController::class);
        Route::post('warehouses/{warehouse}/thresholds', [StockLevelRegistryController::class, 'store'])->name('warehouses.thresholds.store');
        Route::delete('warehouses/{warehouse}/thresholds/{threshold}', [StockLevelRegistryController::class, 'destroy'])->name('warehouses.thresholds.destroy');

        // MQMS Component Import to Warehouse
        Route::get('warehouses/{warehouse}/import-components/sections', [MqmsComponentImportController::class, 'sections'])->name('warehouses.import-components.sections');
        Route::get('warehouses/{warehouse}/import-components/preview', [MqmsComponentImportController::class, 'preview'])->name('warehouses.import-components.preview');
        Route::post('warehouses/{warehouse}/import-components/store', [MqmsComponentImportController::class, 'store'])->name('warehouses.import-components.store');

        // Bulk Item Import (Must be above resource to avoid being caught by {item})
        Route::get('items/bulk-import', [ItemImportController::class, 'showUploadForm'])->name('items.import.form');
        Route::get('items/bulk-import/template', [ItemImportController::class, 'downloadTemplate'])->name('items.import.template');
        Route::post('items/bulk-import/preview', [ItemImportController::class, 'preview'])->name('items.import.preview');
        Route::post('items/bulk-import/store', [ItemImportController::class, 'store'])->name('items.import.store');

        Route::resource('items', ItemController::class);
        Route::post('items/{item}/approve', [ItemController::class, 'approve'])->name('items.approve');
        Route::get('items/{item}/similar', [ItemController::class, 'similar'])->name('items.similar');
        Route::resource('allocations', AllocationController::class)->except(['index', 'create']);

        Route::get('users/{user}/assignments', [LoggerAssignmentController::class, 'edit'])->name('users.assignments.edit');
        Route::post('users/{user}/assignments', [LoggerAssignmentController::class, 'update'])->name('users.assignments.update');
    });

    // Admin only routes
    Route::middleware(['admin'])->group(function () {
        Route::resource('users', UserController::class);
        Route::resource('api-credentials', ApiCredentialController::class);
        Route::resource('mcp-tokens', McpTokenController::class)->only(['index', 'store', 'destroy']);
        Route::resource('item-types', ItemTypeController::class);
        Route::get('settings', [AdminSettingsController::class, 'index'])->name('admin.settings');
        Route::get('disposals', [LedgerController::class, 'pendingDisposals'])->name('ledgers.disposals');
        Route::post('ledgers/{ledger}/approve', [LedgerController::class, 'approve'])->name('ledgers.approve');
        Route::get('items/{item}/merge/search', [ItemController::class, 'searchMergeTargets'])->name('items.merge.search');
        Route::get('items/{item}/merge', [ItemController::class, 'mergeForm'])->name('items.merge.form');
        Route::post('items/{item}/merge', [ItemController::class, 'merge'])->name('items.merge');
    });

    // Discrepancy management for Admin & Supervisor
    Route::middleware(['supervisor'])->group(function () {
        Route::get('discrepancies', [LedgerDiscrepancyController::class, 'index'])->name('discrepancies.index');
        Route::patch('discrepancies/{discrepancy}/resolve', [LedgerDiscrepancyController::class, 'resolve'])->name('discrepancies.resolve');
    });
});
