<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollateralManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberManagementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SiteManagementController;
use App\Http\Controllers\StockOpnameManagementController;
use App\Http\Controllers\SupplierManagementController;
use App\Http\Controllers\SupplierTransactionManagementController;
use App\Http\Controllers\TransactionManagementController;
use App\Http\Controllers\TubeBarcodeManagementController;
use App\Http\Controllers\TubeContentTypeManagementController;
use App\Http\Controllers\TubeManagementController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->name('auth.login');
        Route::get('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('auth.logout');
    });
    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('account')->group(function () {
            Route::get('detail', [AccountController::class, 'detail'])->name('account.detail');
            Route::post('update-password', [AccountController::class, 'updatePassword'])->name('account.update-password');
        });
        Route::prefix('permissions')->middleware(['administrator'])->group(function () {
            Route::get('/', [RolePermissionController::class, 'all'])->name('permission.all');
        });
        Route::prefix('roles')->middleware(['administrator'])->group(function () {
            Route::get('/', [RoleManagementController::class, 'all'])->name('role.all');
            Route::post('index', [RoleManagementController::class, 'index'])->name('role.index');
            Route::post('/', [RoleManagementController::class, 'create'])->name('role.create');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [RoleManagementController::class, 'detail'])->name('role.detail');
                Route::post('/', [RoleManagementController::class, 'update'])->name('role.update');
                Route::delete('/', [RoleManagementController::class, 'delete'])->name('role.delete');
            });
        });
        Route::prefix('users')->middleware(['administrator'])->group(function () {
            Route::get('/', [UserManagementController::class, 'all'])->name('user.all');
            Route::post('index', [UserManagementController::class, 'index'])->name('user.index');
            Route::post('/', [UserManagementController::class, 'create'])->name('user.create');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [UserManagementController::class, 'detail'])->name('user.detail');
                Route::post('/', [UserManagementController::class, 'update'])->name('user.update');
                Route::delete('/', [UserManagementController::class, 'delete'])->name('user.delete');
            });
        });
        Route::prefix('sites')->group(function () {
            Route::get('/', [SiteManagementController::class, 'all'])->name('site.all');
            Route::middleware('administrator')->group(function () {
                Route::post('index', [SiteManagementController::class, 'index'])->name('site.index');
                Route::post('/', [SiteManagementController::class, 'create'])->name('site.create');
                Route::prefix('{uid}')->group(function () {
                    Route::get('/', [SiteManagementController::class, 'detail'])->name('site.detail');
                    Route::post('/', [SiteManagementController::class, 'update'])->name('site.update');
                    Route::delete('/', [SiteManagementController::class, 'delete'])->name('site.delete');
                });
            });
        });
        Route::prefix('suppliers')->group(function () {
            Route::get('/', [SupplierManagementController::class, 'all'])->name('supplier.all');
            Route::post('index', [SupplierManagementController::class, 'index'])->middleware('permission:view-supplier')->name('supplier.index');
            Route::post('/', [SupplierManagementController::class, 'create'])->middleware('permission:create-supplier')->name('supplier.create');
            Route::post('import', [SupplierManagementController::class, 'import'])->middleware('permission:create-supplier')->name('supplier.import');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [SupplierManagementController::class, 'detail'])->middleware('permission:view-supplier')->name('supplier.detail');
                Route::post('/', [SupplierManagementController::class, 'update'])->middleware('permission:update-supplier')->name('supplier.update');
                Route::delete('/', [SupplierManagementController::class, 'delete'])->middleware('permission:delete-supplier')->name('supplier.delete');
            });
        });
        Route::prefix('tube-content-types')->group(function () {
            Route::get('/', [TubeContentTypeManagementController::class, 'all'])->name('content-type.all');
            Route::post('index', [TubeContentTypeManagementController::class, 'index'])->middleware('permission:view-tube-content-type')->name('content-type.index');
            Route::post('/', [TubeContentTypeManagementController::class, 'create'])->middleware('permission:create-tube-content-type')->name('content-type.create');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [TubeContentTypeManagementController::class, 'detail'])->middleware('permission:view-tube-content-type')->name('content-type.detail');
                Route::post('/', [TubeContentTypeManagementController::class, 'update'])->middleware('permission:update-tube-content-type')->name('content-type.update');
                Route::delete('/', [TubeContentTypeManagementController::class, 'delete'])->middleware('permission:delete-tube-content-type')->name('content-type.delete');
            });
        });
        Route::prefix('members')->group(function () {
            Route::get('/', [MemberManagementController::class, 'all'])->name('member.all');
            Route::post('index', [MemberManagementController::class, 'index'])->middleware('permission:view-member')->name('member.index');
            Route::post('/', [MemberManagementController::class, 'create'])->middleware('permission:create-member')->name('member.create');
            Route::post('import', [MemberManagementController::class, 'import'])->middleware('permission:create-member')->name('member.import');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [MemberManagementController::class, 'detail'])->middleware('permission:view-member')->name('member.detail');
                Route::post('/', [MemberManagementController::class, 'update'])->middleware('permission:update-member')->name('member.update');
                Route::delete('/', [MemberManagementController::class, 'delete'])->middleware('permission:delete-member')->name('member.delete');
            });
        });
        Route::prefix('tubes')->group(function () {
            Route::post('index', [TubeManagementController::class, 'index'])->middleware('permission:view-tube')->name('tube.index');
            Route::get('barcode-list', [TubeManagementController::class, 'barcodeList'])->name('tube.barcode-list');
            Route::get('number-list', [TubeManagementController::class, 'numberList'])->name('tube.number-list');
            Route::post('/', [TubeManagementController::class, 'create'])->middleware('permission:create-tube')->name('tube.create');
            Route::post('export', [TubeManagementController::class, 'export'])->middleware('permission:view-tube')->name('tube.export');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [TubeManagementController::class, 'detail'])->middleware('permission:view-tube')->name('tube.detail');
                Route::get('/activate', [TubeManagementController::class, 'activate'])->middleware('permission:update-tube')->name('tube.activate');
                Route::get('/deactivate', [TubeManagementController::class, 'deactivate'])->middleware('permission:update-tube')->name('tube.deactivate');
                Route::post('/', [TubeManagementController::class, 'update'])->middleware('permission:update-tube')->name('tube.update');
                Route::delete('/', [TubeManagementController::class, 'delete'])->middleware('permission:delete-tube')->name('tube.delete');
            });
        });
        Route::prefix('tube-barcodes')->group(function () {
            Route::post('index', [TubeBarcodeManagementController::class, 'index'])->middleware('permission:view-tube-barcode')->name('tube-barcode.index');
            Route::post('update', [TubeBarcodeManagementController::class, 'update'])->middleware('permission:update-tube-barcode')->name('tube-barcode.update');
            Route::prefix('{uid}')->group(function () {
                Route::get('barcode-history', [TubeBarcodeManagementController::class, 'barcodeHistory'])->middleware('permission:view-tube-barcode')->name('tube-barcode.history');
                Route::post('update', [TubeBarcodeManagementController::class, 'updateSingle'])->middleware('permission:update-tube-barcode')->name('tube-barcode.update-single');
            });
        });
        Route::prefix('transactions')->group(function () {
            Route::post('index', [TransactionManagementController::class, 'index'])->middleware('permission:view-transaction')->name('transaction.index');
            Route::post('/', [TransactionManagementController::class, 'create'])->middleware('permission:create-transaction')->name('transaction.create');
            Route::post('export', [TransactionManagementController::class, 'export'])->middleware('permission:view-transaction')->name('transaction.export');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [TransactionManagementController::class, 'detail'])->middleware('permission:view-transaction')->name('transaction.detail');
                Route::post('/', [TransactionManagementController::class, 'update'])->middleware('permission:update-transaction')->name('transaction.update');
                Route::post('add-item', [TransactionManagementController::class, 'addItem'])->middleware('permission:update-transaction')->name('transaction.add-item');
                Route::delete('/', [TransactionManagementController::class, 'delete'])->middleware('permission:delete-transaction')->name('transaction.delete');
                Route::prefix('{tubeUid}')->group(function () {
                    Route::delete('/', [TransactionManagementController::class, 'deleteItem'])->middleware('permission:update-transaction')->name('transaction.delete-item');
                });
            });
        });
        Route::prefix('supplier-transactions')->group(function () {
            Route::post('index', [SupplierTransactionManagementController::class, 'index'])->middleware('permission:view-supplier-transaction')->name('supplier-transaction.index');
            Route::post('/', [SupplierTransactionManagementController::class, 'create'])->middleware('permission:create-supplier-transaction')->name('supplier-transaction.create');
            Route::post('export', [SupplierTransactionManagementController::class, 'export'])->middleware('permission:view-supplier-transaction')->name('supplier-transaction.export');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [SupplierTransactionManagementController::class, 'detail'])->middleware('permission:view-supplier-transaction')->name('supplier-transaction.detail');
                Route::post('/', [SupplierTransactionManagementController::class, 'update'])->middleware('permission:update-supplier-transaction')->name('supplier-transaction.update');
                Route::post('add-item', [SupplierTransactionManagementController::class, 'addItem'])->middleware('permission:update-supplier-transaction')->name('supplier-transaction.add-item');
                Route::delete('/', [SupplierTransactionManagementController::class, 'delete'])->middleware('permission:delete-supplier-transaction')->name('supplier-transaction.delete');
                Route::prefix('{tubeUid}')->group(function () {
                    Route::delete('/', [SupplierTransactionManagementController::class, 'deleteItem'])->middleware('permission:update-supplier-transaction')->name('supplier-transaction.delete-item');
                });
            });
        });
        Route::prefix('reports')->group(function () {
            Route::post('tube-activities', [ReportController::class, 'tubeActivity'])->middleware('permission:view-tube-activity')->name('report.tube-activity');
            Route::post('export-tube-activities', [ReportController::class, 'exportTubeActivity'])->middleware('permission:view-tube-activity')->name('export.tube-activity');
            Route::post('tube-stock-opnames', [ReportController::class, 'tubeStockOpname'])->middleware('permission:view-tube-stock-opname')->name('report.tube-stock-opname');
            Route::post('export-tube-stock-opnames', [ReportController::class, 'exportTubeStockOpname'])->middleware('permission:view-tube-stock-opname')->name('export.tube-stock-opname');
            Route::post('last-tube-position', [ReportController::class, 'tubeLastPosition'])->middleware('permission:view-last-tube-position')->name('report.last-tube-position');
        });
        Route::prefix('stock-opnames')->group(function () {
            Route::get('index', [StockOpnameManagementController::class, 'index'])->middleware('permission:view-stock-opname')->name('stock-opname.index');
            Route::post('tube-list', [StockOpnameManagementController::class, 'tubeList'])->middleware('permission:create-stock-opname')->name('stock-opname.tube-list');
            // Route::post('/', [StockOpnameManagementController::class, 'create'])->middleware('permission:create-stock-opname')->name('stock-opname.create');
            Route::post('/', [StockOpnameManagementController::class, 'createV2'])->middleware('permission:create-stock-opname')->name('stock-opname.create');
            Route::prefix('{stockOpnameUid}')->group(function () {
                Route::post('add-item', [StockOpnameManagementController::class, 'addItemV2'])->middleware('permission:create-stock-opname')->name('stock-opname.create-item');
                Route::get('/', [StockOpnameManagementController::class, 'detail'])->middleware('permission:view-stock-opname')->name('stock-opname.detail');
                Route::delete('/', [StockOpnameManagementController::class, 'delete'])->middleware('permission:delete-stock-opname')->name('stock-opname.delete');
                Route::prefix('{uid}')->group(function () {
                    Route::delete('/', [StockOpnameManagementController::class, 'deleteItemV2'])->middleware('permission:create-stock-opname')->name('stock-opname.delete-item');
                });
            });
        });
        Route::prefix('collaterals')->group(function () {
            Route::get('/', [CollateralManagementController::class, 'index'])->middleware('permission:view-collateral')->name('collateral.index');
            Route::post('/', [CollateralManagementController::class, 'create'])->middleware('permission:create-collateral')->name('collateral.create');
            Route::prefix('{uid}')->group(function () {
                Route::get('/', [CollateralManagementController::class, 'detail'])->middleware('permission:view-collateral')->name('collateral.detail');
                Route::post('add-item', [CollateralManagementController::class, 'addItem'])->middleware('permission:create-collateral-item')->name('collateral.create-item');
                Route::delete('delete-item', [CollateralManagementController::class, 'deleteItem'])->middleware('permission:delete-collateral-item')->name('collateral.delete-item');
                Route::post('/', [CollateralManagementController::class, 'update'])->middleware('permission:update-collateral')->name('collateral.update');
                Route::delete('/', [CollateralManagementController::class, 'delete'])->middleware('permission:delete-collateral')->name('collateral.delete');
            });
        });
        Route::prefix('dashboard')->group(function () {
            Route::get('active-tube-own-count', [DashboardController::class, 'activeTubeOwnCount'])->name('dashboard.tube-own-count');
            Route::post('tubes-by-status', [DashboardController::class, 'tubesByStatus'])->name('dashboard.tube-by-status');
        });
    });
});
