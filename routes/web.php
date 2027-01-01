<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SiteSettingController as AdminSiteSettingController;
use App\Http\Controllers\Admin\SystemTaskSettingController;
use App\Http\Controllers\Admin\TenantController as AdminTenantController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BaqayaController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerStatementController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\DriverShopOrderController;
use App\Http\Controllers\DriverMonitorController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FaviconController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonateController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MainOfflineController;
use App\Http\Controllers\MonthlyStockReportController;
use App\Http\Controllers\OfflineReviewController;
use App\Http\Controllers\OfflinePinController;
use App\Http\Controllers\OfflineSyncHistoryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductPriceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfitReportController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchasePaymentController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\ShopOrderController;
use App\Http\Controllers\ShopOrderReportController;
use App\Http\Controllers\StockAssignmentController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WhatsAppController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/favicon-circle.svg', FaviconController::class)->name('favicon.circle');

// ==========================================
// SUPER ADMIN SAAS PLATFORM ROUTES
// ==========================================
Route::middleware(['auth', 'role:Super Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/toggle-offline-pwa', [AdminDashboardController::class, 'toggleOfflinePwa'])->name('toggle-offline-pwa');
        Route::post('/toggle-main-offline-pwa', [AdminDashboardController::class, 'toggleMainOfflinePwa'])->name('toggle-main-offline-pwa');
        Route::get('/backup', [AdminDashboardController::class, 'downloadBackup'])->name('backup');

        Route::get('/tenants', [AdminTenantController::class, 'index'])->name('tenants.index');
        Route::post('/tenants', [AdminTenantController::class, 'store'])->name('tenants.store');
        Route::post('/tenants/{tenant}/limit', [AdminTenantController::class, 'updateLimit'])->name('tenants.limit');
        Route::post('/tenants/{tenant}/modules', [AdminTenantController::class, 'updateModules'])->name('tenants.modules');
        Route::post('/tenants/{tenant}/renew', [AdminTenantController::class, 'renew'])->name('tenants.renew');
        Route::post('/tenants/{tenant}/toggle', [AdminTenantController::class, 'toggle'])->name('tenants.toggle');

        Route::get('/settings', [AdminSiteSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [AdminSiteSettingController::class, 'update'])->name('settings.update');
    });

// ==========================================
// PROFILE (Super Admin & All Authenticated Users)
// ==========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // OFFLINE DEVICE PIN (Phase 4) — apna PIN set/hataein
    Route::post('/profile/offline-pin', [OfflinePinController::class, 'store'])->name('profile.offline-pin.store');
    Route::delete('/profile/offline-pin', [OfflinePinController::class, 'destroy'])->name('profile.offline-pin.destroy');

    Route::post('save-fcm-token', function (\Illuminate\Http\Request $request) {
        $request->validate(['token' => 'required|string']);
        auth()->user()->update(['fcm_token' => $request->token]);
        return response()->json(['success' => true]);
    })->name('save.fcm.token');
});

// ==========================================
// DASHBOARD — Role-Aware Redirect
// ==========================================
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->hasRole('Super Admin')) {
        return redirect()->route('admin.dashboard');
    }
    if (session()->has('impersonate') || $user->hasRole('Driver')) {
        return redirect()->route('driver.dashboard');
    }
    return app(DashboardController::class)->index();
})->middleware(['auth', 'tenant.active', 'password.changed'])->name('dashboard');

// ==========================================
// MULTI-TENANT CLIENT ERP ROUTES
// ==========================================
Route::middleware(['auth', 'tenant.active', 'station.access', 'password.changed'])->group(function () {

    Route::get('/dashboard/search', [DashboardController::class, 'search'])->name('dashboard.search');

    // MULTI-BRANCH MANAGEMENT (403 blocked in Single mode)
    Route::middleware(['station.access:multi', 'permission:manage branches'])->group(function () {
        Route::resource('branches', BranchController::class)->except(['show']);
    });

    // IMPERSONATION ROUTES (Within Tenant for Client Admin only)
    Route::get('impersonate/leave', [ImpersonateController::class, 'leave'])->name('impersonate.leave');
    Route::get('impersonate/{user}', [ImpersonateController::class, 'loginAs'])
        ->middleware('role:Admin')
        ->name('impersonate');

    // WHATSAPP SESSION CLEAR
    Route::post('sales/clear-whatsapp-session', function () {
        session()->forget(['whatsapp_phone', 'whatsapp_sale_id']);
        return response()->json(['success' => true]);
    })->name('sales.clear.whatsapp.session');

    // INVENTORY & CATALOG
    Route::middleware(['role_or_permission:Admin|view warehouses', 'station.access:module,inventory'])->group(function () {
        Route::resource('warehouses', WarehouseController::class);
        Route::resource('locations', LocationController::class)->except(['show']);
    });

    Route::middleware(['role_or_permission:Admin|view products', 'station.access:module,inventory'])->group(function () {
        Route::resource('units', UnitController::class)->except(['show']);
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('products', ProductController::class);
        Route::get('prices', [ProductPriceController::class, 'index'])->name('prices.index');
        Route::get('prices/{product}/edit', [ProductPriceController::class, 'edit'])->name('prices.edit');
        Route::put('prices/{product}', [ProductPriceController::class, 'update'])->name('prices.update');
    });

    Route::middleware(['role_or_permission:Admin|view stock', 'station.access:module,inventory'])->group(function () {
        Route::resource('stocks', StockController::class)->except(['show', 'destroy']);
    });

    // FLEET & DISPATCH
    Route::middleware(['role_or_permission:Admin|view vehicles', 'station.access:module,fleet'])->group(function () {
        Route::resource('vehicles', VehicleController::class);
    });

    Route::middleware(['role_or_permission:Admin|view assign-stock', 'station.access:module,fleet'])->group(function () {
        Route::resource('stock-assignments', StockAssignmentController::class);
        Route::get('stock-assignments/{stockAssignment}/return', [StockAssignmentController::class, 'returnForm'])->name('stock-assignments.return.form');
        Route::post('stock-assignments/{stockAssignment}/return', [StockAssignmentController::class, 'processReturn'])->name('stock-assignments.return');
        Route::post('stock-assignments/{stockAssignment}/full-return', [StockAssignmentController::class, 'fullReturn'])->name('stock-assignments.full-return');
    });

    // POS & SALES
    Route::middleware(['role_or_permission:Admin|view sales', 'station.access:module,pos'])->group(function () {
        Route::resource('sales', SaleController::class)->except(['edit', 'update']);
        Route::post('sales-store-and-print', [SaleController::class, 'storeAndPrint'])->name('sales.storeAndPrint');
        Route::get('sales-get-stock', [SaleController::class, 'getStock'])->name('sales.getStock');
        Route::get('sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');
        Route::get('sales/{sale}/invoice-print', [SaleController::class, 'printInvoice'])->name('sales.invoicePrint');
        Route::post('sales-store-and-print-a4', [SaleController::class, 'storeAndPrintA4'])->name('sales.storeAndPrintA4');
        Route::post('sales/{sale}/resend-email', [SaleController::class, 'resendEmail'])->name('sales.resendEmail');
    });

    // SALE RETURNS
    Route::middleware(['role_or_permission:Admin|view sale returns', 'station.access:module,returns'])->group(function () {
        Route::resource('sale-returns', SaleReturnController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
        Route::get('sale-returns/{saleReturn}/print', [SaleReturnController::class, 'print'])->name('sale-returns.print');
    });

    // SHOP ORDERS — driver/office order booking, admin Live Board
    Route::middleware(['station.access:module,shop_orders'])->group(function () {
        Route::middleware(['role_or_permission:Admin|view shop orders'])->group(function () {
            Route::get('shop-orders', [ShopOrderController::class, 'index'])->name('shop-orders.index');
            Route::get('shop-orders/live', [ShopOrderController::class, 'live'])->name('shop-orders.live');
            Route::get('shop-orders/reports', [ShopOrderReportController::class, 'index'])->name('shop-orders.reports');
            Route::get('shop-orders/reports/export', [ShopOrderReportController::class, 'export'])->name('shop-orders.reports.export');
            Route::get('shop-orders/{shopOrder}/print', [ShopOrderController::class, 'print'])->name('shop-orders.print');
        });

        Route::middleware(['role_or_permission:Admin|create shop orders'])->group(function () {
            Route::get('shop-orders/create', [ShopOrderController::class, 'create'])->name('shop-orders.create');
            Route::post('shop-orders', [ShopOrderController::class, 'store'])->name('shop-orders.store');
        });

        Route::middleware(['role_or_permission:Admin|view shop orders'])->group(function () {
            Route::get('shop-orders/{shopOrder}', [ShopOrderController::class, 'show'])->name('shop-orders.show');
        });

        Route::middleware(['role_or_permission:Admin|edit shop orders'])->group(function () {
            Route::get('shop-orders/{shopOrder}/edit', [ShopOrderController::class, 'edit'])->name('shop-orders.edit');
            Route::put('shop-orders/{shopOrder}', [ShopOrderController::class, 'update'])->name('shop-orders.update');
            Route::post('shop-orders/{shopOrder}/confirm', [ShopOrderController::class, 'confirm'])->name('shop-orders.confirm');
            Route::post('shop-orders/{shopOrder}/dispatch', [ShopOrderController::class, 'dispatch'])->name('shop-orders.dispatch');
            Route::post('shop-orders/{shopOrder}/deliver', [ShopOrderController::class, 'deliver'])->name('shop-orders.deliver');
            Route::post('shop-orders/{shopOrder}/cancel', [ShopOrderController::class, 'cancel'])->name('shop-orders.cancel');
            Route::post('shop-orders/{shopOrder}/convert-to-sale', [ShopOrderController::class, 'convertToSale'])->name('shop-orders.convert');
        });

        Route::middleware(['role_or_permission:Admin|delete shop orders'])->group(function () {
            Route::delete('shop-orders/{shopOrder}', [ShopOrderController::class, 'destroy'])->name('shop-orders.destroy');
        });
    });

    // CUSTOMERS, BAQAYA & PAYMENTS
    Route::middleware(['role_or_permission:Admin|view baqaya', 'station.access:module,baqaya'])->group(function () {
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('payments/{payment}/print', [PaymentController::class, 'print'])->name('payments.print');
        Route::get('payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
        Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
        Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');

        Route::prefix('baqaya')->name('baqaya.')->group(function () {
            Route::get('/', [BaqayaController::class, 'index'])->name('index');
            Route::get('/print-pending', [BaqayaController::class, 'pendingPrint'])->name('print-pending');
            Route::get('/{customer}', [BaqayaController::class, 'show'])->name('show');
            Route::get('/{customer}/whatsapp', [BaqayaController::class, 'whatsappSlip'])->name('whatsapp');
            Route::get('/{customer}/whatsapp-send', [BaqayaController::class, 'whatsappDirect'])->name('whatsapp.send');
            Route::get('/{customer}/whatsapp-link', [BaqayaController::class, 'whatsappLink'])->name('whatsapp.link');
        });
    });

    Route::middleware(['role_or_permission:Admin|view customers|view shops|view baqaya', 'station.access:module,baqaya'])->group(function () {
        Route::resource('customers', CustomerController::class);
        Route::get('customers-ledger', [CustomerController::class, 'ledgerIndex'])->name('customers.ledger.index');
        Route::get('customers/{customer}/ledger', [CustomerController::class, 'ledger'])->name('customers.ledger');
        Route::post('customers/quick-store', [CustomerController::class, 'quickStore'])->name('customers.quickStore');
        Route::post('customers/{customer}/send-whatsapp', [WhatsAppController::class, 'sendReminder'])->name('customers.sendWhatsapp');

        // CUSTOMER STATEMENTS
        Route::get('customers/{customer}/statements', [CustomerStatementController::class, 'index'])->name('customers.statements.index');
        Route::post('customers/{customer}/statements', [CustomerStatementController::class, 'store'])->name('customers.statements.store');
        Route::get('customer-statements/{statement}', [CustomerStatementController::class, 'show'])->name('customer-statements.show');
        Route::get('customer-statements/{statement}/pdf', [CustomerStatementController::class, 'pdf'])->name('customer-statements.pdf');
        Route::get('customer-statements/{statement}/print', [CustomerStatementController::class, 'print'])->name('customer-statements.print');
    });

    // SUPPLIERS & PURCHASES
    Route::middleware(['role_or_permission:Admin|view purchases', 'station.access:module,purchases'])->group(function () {
        Route::resource('suppliers', SupplierController::class);
        Route::resource('purchases', PurchaseController::class);
        Route::post('purchases/{purchase}/payments', [PurchasePaymentController::class, 'store'])->name('purchases.payments.store');
        Route::delete('purchase-payments/{payment}', [PurchasePaymentController::class, 'destroy'])->name('purchases.payments.destroy');

        // PURCHASE RETURNS (supplier ko maal wapas)
        Route::middleware(['role_or_permission:Admin|view purchase returns'])->group(function () {
            Route::resource('purchase-returns', \App\Http\Controllers\PurchaseReturnController::class);
        });
    });

    // EXPENSES
    Route::middleware(['role_or_permission:Admin|view expenses', 'station.access:module,expenses'])->group(function () {
        Route::resource('expenses', ExpenseController::class);
    });

    // MAIN OFFLINE SYNC (Phase 1) — Super Admin global toggle + tenant 'offline'
    // module dono ON hon tabhi chalta hai; checks controller mein hain taake
    // band hone par saaf JSON 403 mile (driver offline pattern jaisa).
    Route::get('offline/bootstrap', [MainOfflineController::class, 'bootstrap'])->name('offline.bootstrap');
    Route::post('offline/sync', [MainOfflineController::class, 'sync'])->name('offline.sync');

    // OFFLINE ADMIN REVIEW — stock-short sales ki kami yahan resolve/dismiss hoti hai
    Route::middleware(['role_or_permission:Admin|view stock', 'station.access:module,offline'])->group(function () {
        Route::get('offline-reviews', [OfflineReviewController::class, 'index'])->name('offline-reviews.index');
        Route::get('offline-reviews/export.csv', [OfflineReviewController::class, 'exportCsv'])->name('offline-reviews.export');
        Route::post('offline-reviews/bulk-dismiss', [OfflineReviewController::class, 'bulkDismiss'])->name('offline-reviews.bulk-dismiss');
        Route::post('offline-reviews/{review}/resolve', [OfflineReviewController::class, 'resolve'])->name('offline-reviews.resolve');
        Route::post('offline-reviews/{review}/dismiss', [OfflineReviewController::class, 'dismiss'])->name('offline-reviews.dismiss');
    });

    // OFFLINE SYNC HISTORY (Phase 4) — sync batches + devices ki audit list
    Route::middleware(['role_or_permission:Admin|view stock', 'station.access:module,offline'])->group(function () {
        Route::get('offline-sync-history', [OfflineSyncHistoryController::class, 'index'])->name('offline-sync-history.index');
    });

    // OFFLINE PIN ADMIN RESET (Phase 4) — Admin kisi user ka PIN reset kar sakta hai
    Route::middleware(['role_or_permission:Admin|view users', 'station.access:module,users'])->group(function () {
        Route::post('users/{user}/reset-offline-pin', [OfflinePinController::class, 'reset'])->name('users.reset-offline-pin');
    });

    // OFFLINE REPORTS (Phase 3) — snapshot se banti estimate reports,
    // asal final report sync ke baad server se banti hai.
    Route::middleware(['role_or_permission:Admin|view reports', 'station.access:module,offline'])->group(function () {
        Route::get('offline-reports', fn () => view('offline-reports.index'))->name('offline-reports.index');
    });

    // REPORTS
    Route::middleware(['role_or_permission:Admin|view reports', 'station.access:module,reports'])->group(function () {
        Route::prefix('reports/daily')->name('reports.daily.')->group(function () {
            Route::get('/', [DailyReportController::class, 'index'])->name('index');
            Route::get('/pdf', [DailyReportController::class, 'pdf'])->name('pdf');
            Route::get('/print', [DailyReportController::class, 'print'])->name('print');
        });

        Route::prefix('reports/stock')->name('reports.stock.')->group(function () {
            Route::get('/', [MonthlyStockReportController::class, 'index'])->name('index');
            Route::get('/{month}', [MonthlyStockReportController::class, 'show'])->name('show');
            Route::get('/{month}/{lens}', [MonthlyStockReportController::class, 'show'])->name('show.lens');
            Route::get('/{month}/{lens}/pdf', [MonthlyStockReportController::class, 'pdf'])->name('pdf');
        });

        Route::prefix('reports/sales')->name('reports.sales.')->group(function () {
            Route::get('/', [SalesReportController::class, 'index'])->name('index');
            Route::get('/pdf', [SalesReportController::class, 'pdf'])->name('pdf');
            Route::get('/print', [SalesReportController::class, 'print'])->name('print');
        });

        Route::get('reports/profit', [ProfitReportController::class, 'index'])
            ->name('reports.profit.index')
            ->middleware('role_or_permission:Admin|view profit reports');
        Route::get('reports/profit/pdf', [ProfitReportController::class, 'pdf'])
            ->name('reports.profit.pdf')
            ->middleware('role_or_permission:Admin|view profit reports');
        Route::get('reports/profit/print', [ProfitReportController::class, 'print'])
            ->name('reports.profit.print')
            ->middleware('role_or_permission:Admin|view profit reports');
    });

    // USERS & ACCESS
    Route::middleware(['role_or_permission:Admin|view users', 'station.access:module,users'])->group(function () {
        Route::resource('users', UserController::class);

        // ACTIVITY LOG — 'view activity logs' permission mojood nahi,
        // is liye admin oversight ke qareeb tareen 'view users' se gate kiya gaya hai
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });
    Route::middleware(['role_or_permission:Admin|view roles', 'station.access:module,users'])->group(function () {
        Route::resource('roles', RoleController::class)->except(['show']);
    });

    // DRIVERS MONITORING
    Route::middleware(['role_or_permission:Admin|view drivers', 'station.access:module,drivers'])->group(function () {
        Route::get('drivers', [DriverMonitorController::class, 'index'])->name('drivers.index');
        Route::get('drivers/ledger', [DriverMonitorController::class, 'ledger'])->name('drivers.ledger');
        Route::get('drivers/{user}', [DriverMonitorController::class, 'show'])->name('drivers.show');
    });

    // SYSTEM TASK SETTINGS & BACKUPS
    Route::middleware(['role_or_permission:Admin|view backups', 'station.access:module,backups'])->group(function () {
        Route::post('system-task-settings/portal-security', [SystemTaskSettingController::class, 'updatePortalSecurity'])
            ->name('admin.system-task-settings.portal-security');
        Route::resource('system-task-settings', SystemTaskSettingController::class)
            ->except(['show'])
            ->names('admin.system-task-settings');

        Route::prefix('backups')->name('backups.')->group(function () {
            Route::get('/', [BackupController::class, 'index'])->name('index');
            Route::get('/{id}/view', [BackupController::class, 'show'])->name('show');
            // Backup file download/restore/delete sirf un users ke liye jin ke paas
            // mutaliqa permission ho — 'view backups' akela kafi nahi
            Route::get('/download/{id}', [BackupController::class, 'download'])->name('download')
                ->middleware('permission:create backups|restore backups');
            Route::post('/restore/{id}', [BackupController::class, 'restore'])->name('restore')
                ->middleware('permission:restore backups');
            Route::delete('/{id}', [BackupController::class, 'destroy'])->name('destroy')
                ->middleware('permission:delete backups');
            Route::post('/run-now', [BackupController::class, 'runNow'])->name('runNow')
                ->middleware('permission:create backups');
        });
    });

    // DRIVER PORTAL ROUTES
    Route::middleware(['driver', 'password.changed'])->prefix('driver')->name('driver.')->group(function () {
        Route::get('/dashboard', [DriverController::class, 'dashboard'])->name('dashboard');
        Route::get('/offline-bootstrap', [DriverController::class, 'offlineBootstrap'])->name('offline.bootstrap');
        Route::post('/offline-sync', [DriverController::class, 'offlineSync'])->name('offline.sync');
        Route::get('/sales', [DriverController::class, 'sales'])->name('sales');
        Route::get('/sales/{sale}', [DriverController::class, 'showSale'])->name('sale.show');

        Route::get('/pos', [DriverController::class, 'pos'])->name('pos');
        Route::post('/pos', [DriverController::class, 'storeSale'])->name('pos.store');

        // SHOP ORDERS — driver shop se order leta hai, admin ko Live Board par milta hai
        Route::get('/orders', [DriverShopOrderController::class, 'index'])->name('orders');
        Route::get('/orders/create', [DriverShopOrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [DriverShopOrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{shopOrder}', [DriverShopOrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{shopOrder}/edit', [DriverShopOrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{shopOrder}', [DriverShopOrderController::class, 'update'])->name('orders.update');
        Route::post('/orders/{shopOrder}/cancel', [DriverShopOrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('/stock', [DriverController::class, 'returns'])->name('stock.index');
        Route::get('/stock/{stockAssignment}', [DriverController::class, 'showAssignment'])->name('stock.show');
        Route::get('/stock/{stockAssignment}/return', [DriverController::class, 'returnForm'])->name('stock.return.form');
        Route::post('/stock/{stockAssignment}/return', [DriverController::class, 'processReturn'])->name('stock.return');
        Route::post('/stock/{stockAssignment}/fullReturn', [DriverController::class, 'fullReturn'])->name('stock.full-return');
    });
});

require __DIR__ . '/auth.php';
