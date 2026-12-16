<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogSyncController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentationController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\InvestorPortalController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\ShopEmployeeController;
use App\Http\Controllers\Api\ShopInvestorController;
use App\Http\Controllers\Api\ShopInvestorReportController;
use App\Http\Controllers\Api\ShopRegistrationController;
use App\Http\Controllers\Api\ShopSubscriptionController;
use App\Http\Controllers\Api\StockAuditController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Middleware\EnsureApiDocsAccessible;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiDocsAccessible::class)->group(function (): void {
    Route::get('documentation', [DocumentationController::class, 'ui']);
    Route::get('documentation.json', [DocumentationController::class, 'spec']);
});

Route::get('plans', [PlanController::class, 'index']);
Route::get('shop-types', [CatalogSyncController::class, 'shopTypes']);

Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('signup', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('shops/register', [ShopRegistrationController::class, 'store'])->middleware('throttle:5,1');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,5');
Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,10');

Route::middleware('api.token')->group(function (): void {
    Route::get('me', [AuthController::class, 'me']);
    Route::match(['put', 'patch'], 'me', [AuthController::class, 'updateMe']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('change-password', [AuthController::class, 'changePassword'])->middleware('throttle:5,1');
    Route::post('new-password', [AuthController::class, 'changePassword'])->middleware('throttle:5,1');

    Route::get('shops', [ShopController::class, 'index']);
    Route::post('shops', [ShopController::class, 'store'])->middleware('throttle:10,1');
    Route::get('investor/dashboard', [InvestorPortalController::class, 'dashboard']);

    Route::prefix('shops/{shop}')->middleware('shop.member')->group(function (): void {
        Route::get('dashboard', [DashboardController::class, 'show']);
        Route::get('subscription', [ShopSubscriptionController::class, 'show']);
        Route::post('subscription/payments', [ShopSubscriptionController::class, 'storePayment'])->middleware('throttle:5,1');
        Route::get('subscription/payments/{payment}/screenshot', [ShopSubscriptionController::class, 'downloadScreenshot'])
            ->name('api.shops.subscription.payments.screenshot');

        Route::middleware('shop.subscribed')->group(function (): void {
            Route::match(['put', 'patch'], '/', [ShopController::class, 'update']);
            Route::post('catalog/import-global', [CatalogSyncController::class, 'importGlobal'])->middleware('throttle:10,1');
            Route::post('catalog/copy-from/{sourceShop}', [CatalogSyncController::class, 'copyFromShop'])->middleware('throttle:10,1');

            Route::get('employees', [ShopEmployeeController::class, 'index']);
            Route::post('employees', [ShopEmployeeController::class, 'store'])->middleware('throttle:10,1');
            Route::patch('employees/{employee}', [ShopEmployeeController::class, 'update'])->middleware('throttle:15,1');
            Route::delete('employees/{employee}', [ShopEmployeeController::class, 'destroy'])->middleware('throttle:10,1');

            Route::scopeBindings()->group(function (): void {
                Route::get('investors', [ShopInvestorController::class, 'index']);
                Route::post('investors', [ShopInvestorController::class, 'store'])->middleware('throttle:10,1');
                Route::match(['put', 'patch'], 'investors/{investor}', [ShopInvestorController::class, 'update'])->middleware('throttle:15,1');
                Route::delete('investors/{investor}', [ShopInvestorController::class, 'destroy'])->middleware('throttle:10,1');
                Route::get('investor-reports', [ShopInvestorReportController::class, 'index']);
                Route::post('investor-reports/generate', [ShopInvestorReportController::class, 'generate'])->middleware('throttle:5,1');

                Route::get('expense-types', [ExpenseController::class, 'types']);
                Route::post('expense-types', [ExpenseController::class, 'storeType'])->middleware('throttle:10,1');
                Route::get('expenses', [ExpenseController::class, 'index']);
                Route::post('expenses', [ExpenseController::class, 'store'])->middleware('throttle:15,1');
                Route::match(['put', 'patch'], 'expenses/{expense}', [ExpenseController::class, 'update'])->middleware('throttle:15,1');
                Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->middleware('throttle:10,1');

                Route::get('sales', [SaleController::class, 'index']);
                Route::post('sales', [SaleController::class, 'store'])->middleware('throttle:15,1');
                Route::match(['put', 'patch'], 'sales/{sale}', [SaleController::class, 'update'])->middleware('throttle:15,1');
                Route::delete('sales/{sale}', [SaleController::class, 'destroy'])->middleware('throttle:10,1');

                Route::get('purchases', [PurchaseController::class, 'index']);
                Route::post('purchases', [PurchaseController::class, 'store'])->middleware('throttle:15,1');
                Route::match(['put', 'patch'], 'purchases/{purchase}', [PurchaseController::class, 'update'])->middleware('throttle:15,1');
                Route::delete('purchases/{purchase}', [PurchaseController::class, 'destroy'])->middleware('throttle:10,1');
                Route::get('purchases/{purchase}/slip', [PurchaseController::class, 'downloadSlip'])
                    ->name('api.shops.purchases.slip');

                Route::get('suppliers', [SupplierController::class, 'index']);
                Route::post('suppliers', [SupplierController::class, 'store'])->middleware('throttle:15,1');
                Route::match(['put', 'patch'], 'suppliers/{supplier}', [SupplierController::class, 'update'])->middleware('throttle:15,1');
                Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->middleware('throttle:10,1');
                Route::get('suppliers/{supplier}/transactions', [SupplierController::class, 'transactions']);
                Route::post('suppliers/{supplier}/transactions', [SupplierController::class, 'storeTransaction'])->middleware('throttle:15,1');

                Route::get('customers', [CustomerController::class, 'index']);
                Route::post('customers', [CustomerController::class, 'store'])->middleware('throttle:15,1');
                Route::match(['put', 'patch'], 'customers/{customer}', [CustomerController::class, 'update'])->middleware('throttle:15,1');
                Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->middleware('throttle:10,1');
                Route::get('customers/{customer}/transactions', [CustomerController::class, 'transactions']);
                Route::post('customers/{customer}/transactions', [CustomerController::class, 'storeTransaction'])->middleware('throttle:15,1');

                Route::get('products/report', [ProductController::class, 'report']);
                Route::get('products/export', [ProductController::class, 'export']);
                Route::get('products/example-csv', [ProductController::class, 'exampleCsv']);
                Route::post('products/import', [ProductController::class, 'import'])->middleware('throttle:5,1');
                Route::get('categories', [CategoryController::class, 'index']);
                Route::post('categories', [CategoryController::class, 'store']);
                Route::match(['put', 'patch'], 'categories/{category}', [CategoryController::class, 'update']);
                Route::get('products', [ProductController::class, 'index']);
                Route::post('products', [ProductController::class, 'store']);
                Route::match(['put', 'patch'], 'products/{product}', [ProductController::class, 'update']);
                Route::get('products/{product}', [ProductController::class, 'show']);
                Route::post('products/{product}/stock', [ProductController::class, 'updateStock']);

                Route::get('stock-audits', [StockAuditController::class, 'index']);
                Route::post('stock-audits', [StockAuditController::class, 'store'])->middleware('throttle:15,1');
                Route::get('stock-audits/{stockAudit}', [StockAuditController::class, 'show']);
                Route::match(['put', 'patch'], 'stock-audits/{stockAudit}', [StockAuditController::class, 'update'])->middleware('throttle:15,1');
                Route::post('stock-audits/{stockAudit}/finalize', [StockAuditController::class, 'finalize'])->middleware('throttle:10,1');
                Route::delete('stock-audits/{stockAudit}', [StockAuditController::class, 'destroy'])->middleware('throttle:10,1');
            });
        });
    });
});
