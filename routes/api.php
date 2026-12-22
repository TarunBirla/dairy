<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CoreApiController;
use App\Http\Controllers\Api\DairyBranchApiController;
use App\Http\Controllers\Api\ProcurementApiController;
use App\Http\Controllers\Api\MobileDairyApiController;
use App\Http\Controllers\Api\WalletApiController;
use App\Http\Controllers\Api\MilkSaleApiController;
use App\Http\Controllers\Api\FleetApiController;
use App\Http\Controllers\Api\InventoryApiController;
use App\Http\Controllers\Api\PosDeliveryApiController;
use App\Http\Controllers\Api\AdminReportsApiController;

/*
|--------------------------------------------------------------------------
| SmartDairy API Routes (Bearer Token via Laravel Sanctum)
|--------------------------------------------------------------------------
|
| All Procurement & Farmers endpoints are protected with `auth:sanctum`
| Bearer Token authentication for Dairy Admin & authorized staff.
| Both `/api/v1/...` and `/api/...` prefixes are supported.
|
*/

$registerProcurementRoutes = function () {
    // 0. Authentication (Public Login/Register + Protected Profile/Logout)
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthApiController::class, 'login']);
        Route::post('/register', [AuthApiController::class, 'register']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthApiController::class, 'me']);
            Route::put('/profile', [AuthApiController::class, 'updateProfile']);
            Route::post('/logout', [AuthApiController::class, 'logout']);
        });
    });

    // Core Authenticated Workspace APIs
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/dashboard', [CoreApiController::class, 'dashboard']);
        Route::get('/notifications', [CoreApiController::class, 'notifications']);
        Route::post('/notifications/mark-all-read', [CoreApiController::class, 'markAllNotificationsRead']);
        Route::post('/notifications/{id}/read', [CoreApiController::class, 'markNotificationRead']);
        Route::post('/notifications/{id}/unread', [CoreApiController::class, 'markNotificationUnread']);
        Route::post('/notifications/{id}/archive', [CoreApiController::class, 'archiveNotification']);
        Route::post('/notifications/{id}/unarchive', [CoreApiController::class, 'unarchiveNotification']);
        Route::get('/my-subscription', [CoreApiController::class, 'mySubscription']);
        Route::post('/my-subscription/subscribe', [CoreApiController::class, 'subscribe']);

        Route::get('/branches', [DairyBranchApiController::class, 'index']);
        Route::post('/branches/request', [DairyBranchApiController::class, 'storeRequest']);
        Route::post('/branches/{branch}/impersonate', [DairyBranchApiController::class, 'impersonate']);
    });

    // Protected Procurement & Farmers Module APIs (Bearer Token Required)
    Route::middleware('auth:sanctum')->prefix('procurement')->group(function () {

        // 1. Collection History & Intake
        Route::get('/collections', [ProcurementApiController::class, 'collectionsIndex']);
        Route::get('/collections/meta', [ProcurementApiController::class, 'collectionsMeta']);
        Route::get('/collections/check-duplicate', [ProcurementApiController::class, 'collectionsCheckDuplicate']);
        Route::post('/collections/calculate-rate', [ProcurementApiController::class, 'collectionsCalculateRate']);
        Route::post('/collections', [ProcurementApiController::class, 'collectionsStore']);
        Route::get('/collections/{collection}', [ProcurementApiController::class, 'collectionsShow']);
        Route::put('/collections/{collection}', [ProcurementApiController::class, 'collectionsUpdate']);
        Route::delete('/collections/{collection}', [ProcurementApiController::class, 'collectionsDestroy']);

        // 2. Farmers Master
        Route::get('/farmers', [ProcurementApiController::class, 'farmersIndex']);
        Route::post('/farmers', [ProcurementApiController::class, 'farmersStore']);
        Route::post('/farmers/bulk-import', [ProcurementApiController::class, 'farmersBulkImport']);
        Route::get('/farmers/{farmer}', [ProcurementApiController::class, 'farmersShow']);
        Route::get('/farmers/{farmer}/passbook', [ProcurementApiController::class, 'farmersPassbook']);
        Route::post('/farmers/{farmer}/provision-login', [\App\Http\Controllers\Api\Farmer\FarmerAuthApiController::class, 'provisionLogin']);
        Route::put('/farmers/{farmer}', [ProcurementApiController::class, 'farmersUpdate']);
        Route::delete('/farmers/{farmer}', [ProcurementApiController::class, 'farmersDestroy']);

        // 3. Smart Dairy Suite (8-IN-1 Dedicated Software)
        Route::prefix('mobile-dairy')->group(function () {
            Route::get('/farmers', [MobileDairyApiController::class, 'farmersHub']);
            Route::get('/farmer/{farmer}', [MobileDairyApiController::class, 'farmerSuite']);
            Route::post('/calc-rate', [MobileDairyApiController::class, 'calculateRate']);
            Route::post('/milk-entry/{farmer}', [MobileDairyApiController::class, 'storeMilkEntry']);
            Route::put('/milk-entry/{collection}', [MobileDairyApiController::class, 'updateMilkEntry']);
            Route::post('/loans/{farmer}', [MobileDairyApiController::class, 'storeLoan']);
            Route::post('/loans/{loan}/repayment', [MobileDairyApiController::class, 'storeLoanRepayment']);
            Route::post('/deductions/{farmer}', [MobileDairyApiController::class, 'storeDeduction']);
            Route::get('/products', [MobileDairyApiController::class, 'products']);
            Route::post('/products/{farmer}', [MobileDairyApiController::class, 'storeProductSale']);
            Route::post('/emergency/{farmer}', [MobileDairyApiController::class, 'storeEmergencyFund']);
            Route::post('/emergency/{emergencyFund}/recovery', [MobileDairyApiController::class, 'recordEmergencyRecovery']);
            Route::post('/invoices/{farmer}', [MobileDairyApiController::class, 'generateInvoice']);
            Route::post('/invoices/{invoice}/mark-paid', [MobileDairyApiController::class, 'markInvoicePaid']);
            Route::get('/invoices/{invoice}/slip', [MobileDairyApiController::class, 'invoiceSlip']);
        });

        // 4. Rate Charts (Fat/SNF)
        Route::get('/rate-charts', [ProcurementApiController::class, 'rateChartsIndex']);
        Route::post('/rate-charts', [ProcurementApiController::class, 'rateChartsStore']);
        Route::get('/rate-charts/sample-template', [ProcurementApiController::class, 'rateChartsSampleTemplate']);
        Route::post('/rate-charts/import', [ProcurementApiController::class, 'rateChartsImport']);
        Route::post('/rate-charts/apply-correction', [ProcurementApiController::class, 'rateChartsApplyCorrection']);
        Route::get('/rate-charts/{rate}', [ProcurementApiController::class, 'rateChartsShow']);
        Route::put('/rate-charts/{rate}', [ProcurementApiController::class, 'rateChartsUpdate']);
        Route::delete('/rate-charts/{rate}', [ProcurementApiController::class, 'rateChartsDestroy']);
        Route::post('/rate-charts/{rate}/set-default', [ProcurementApiController::class, 'rateChartsSetDefault']);
        Route::get('/rate-charts/{rate}/assigned-farmers', [ProcurementApiController::class, 'rateChartsAssignedFarmers']);
        Route::post('/rate-charts/{rate}/assign', [ProcurementApiController::class, 'rateChartsAssign']);
        Route::delete('/rate-charts/{rate}/unassign/{farmer}', [ProcurementApiController::class, 'rateChartsUnassignFarmer']);

        // 5. Farmer Settlements
        Route::get('/settlements', [ProcurementApiController::class, 'settlementsIndex']);
        Route::get('/settlements/preview', [ProcurementApiController::class, 'settlementsPreview']);
        Route::get('/settlements/bulk-queue', [ProcurementApiController::class, 'settlementsBulkQueue']);
        Route::get('/settlements/pending-invoices', [ProcurementApiController::class, 'settlementsPendingInvoices']);
        Route::post('/settlements/settle-invoices', [ProcurementApiController::class, 'settlementsSettleInvoices']);
        Route::post('/settlements', [ProcurementApiController::class, 'settlementsStore']);
        Route::get('/settlements/{settlement}', [ProcurementApiController::class, 'settlementsShow']);
        Route::delete('/settlements/{settlement}', [ProcurementApiController::class, 'settlementsDestroy']);

        // 6. Advance & Loans
        Route::get('/advances', [ProcurementApiController::class, 'advancesIndex']);
        Route::post('/advances', [ProcurementApiController::class, 'advancesStore']);
        Route::post('/advances/receive', [ProcurementApiController::class, 'advancesReceive']);
        Route::get('/advances/ledger/{farmer}', [ProcurementApiController::class, 'advancesLedger']);
        Route::get('/advances/{advance}', [ProcurementApiController::class, 'advancesShow']);
        Route::put('/advances/{advance}', [ProcurementApiController::class, 'advancesUpdate']);
        Route::delete('/advances/{advance}', [ProcurementApiController::class, 'advancesDestroy']);

        // 7. Deductions & Wallets
        Route::get('/deductions', [ProcurementApiController::class, 'deductionsIndex']);
        Route::post('/deductions', [ProcurementApiController::class, 'deductionsStore']);
        Route::post('/deductions/import', [ProcurementApiController::class, 'deductionsImport']);
        Route::get('/deductions/farmer/{farmer}', [ProcurementApiController::class, 'deductionsFarmerHistory']);
        Route::get('/deductions/{deduction}', [ProcurementApiController::class, 'deductionsShow']);
        Route::put('/deductions/{deduction}', [ProcurementApiController::class, 'deductionsUpdate']);
        Route::delete('/deductions/{deduction}', [ProcurementApiController::class, 'deductionsDestroy']);

        Route::get('/deduction-categories', [WalletApiController::class, 'categoriesIndex']);
        Route::post('/deduction-categories', [WalletApiController::class, 'categoriesStore']);
        Route::put('/deduction-categories/{id}', [WalletApiController::class, 'categoriesUpdate']);
        Route::delete('/deduction-categories/{id}', [WalletApiController::class, 'categoriesDestroy']);

        Route::get('/wallets', [WalletApiController::class, 'walletsIndex']);
        Route::get('/wallets/{farmerId}', [WalletApiController::class, 'walletsShow']);
        Route::post('/wallets/{farmerId}/deduct', [WalletApiController::class, 'walletsAddDeduction']);
        Route::post('/wallets/{farmerId}/adjust', [WalletApiController::class, 'walletsAdjust']);
        Route::post('/wallets/{farmerId}/recalculate', [WalletApiController::class, 'walletsRecalculate']);

        // 8. Farmer Invoices
        Route::get('/farmer-invoices', [ProcurementApiController::class, 'invoicesIndex']);
        Route::post('/farmer-invoices/generate', [ProcurementApiController::class, 'invoicesGenerate']);
        Route::post('/farmer-invoices/bulk-approve', [ProcurementApiController::class, 'invoicesBulkApprove']);
        Route::post('/farmer-invoices/bulk-delete', [ProcurementApiController::class, 'invoicesBulkDelete']);
        Route::get('/farmer-invoices/{invoice}', [ProcurementApiController::class, 'invoicesShow']);
        Route::get('/farmer-invoices/{invoice}/preview', [ProcurementApiController::class, 'invoicesPreview']);
        Route::post('/farmer-invoices/{invoice}/verify-save', [ProcurementApiController::class, 'invoicesVerifyAndSave']);
        Route::post('/farmer-invoices/{invoice}/add-milk-entry', [ProcurementApiController::class, 'invoicesAddMilkEntry']);
        Route::delete('/farmer-invoices/{invoice}', [ProcurementApiController::class, 'invoicesDestroy']);
    });

    // Additional SaaS Modules (Bearer Token Required)
    Route::middleware('auth:sanctum')->group(function () {
        // Module B: Milk Sales & Buyers
        Route::get('/milk-sales', [MilkSaleApiController::class, 'index']);
        Route::post('/milk-sales', [MilkSaleApiController::class, 'store']);
        Route::get('/milk-sales/report', [MilkSaleApiController::class, 'salesReport']);
        Route::post('/milk-sales/calculate-rate', [MilkSaleApiController::class, 'calculateRate']);
        Route::get('/milk-sales/rate-charts', [MilkSaleApiController::class, 'rateCharts']);
        Route::post('/milk-sales/rate-charts/set-default', [MilkSaleApiController::class, 'setDefaultRateChart']);
        Route::get('/milk-sales/{id}/slip', [MilkSaleApiController::class, 'slip']);
        Route::put('/milk-sales/{id}', [MilkSaleApiController::class, 'update']);
        Route::delete('/milk-sales/{id}', [MilkSaleApiController::class, 'destroy']);

        Route::get('/buyers', [MilkSaleApiController::class, 'buyersIndex']);
        Route::post('/buyers', [MilkSaleApiController::class, 'buyersStore']);
        Route::get('/buyers/khata', [MilkSaleApiController::class, 'buyersKhata']);
        Route::post('/buyers/payments', [MilkSaleApiController::class, 'buyersStorePayment']);
        Route::get('/buyers/{id}/bill', [MilkSaleApiController::class, 'buyersBill']);
        Route::put('/buyers/{id}', [MilkSaleApiController::class, 'buyersUpdate']);
        Route::post('/buyers/{id}/toggle-status', [MilkSaleApiController::class, 'buyersToggleStatus']);
        Route::delete('/buyers/{id}', [MilkSaleApiController::class, 'buyersDestroy']);

        Route::get('/buyer-invoices', [MilkSaleApiController::class, 'invoicesIndex']);
        Route::post('/buyer-invoices/generate', [MilkSaleApiController::class, 'invoicesGenerate']);
        Route::post('/buyer-invoices/bulk-approve', [MilkSaleApiController::class, 'invoicesBulkApprove']);
        Route::get('/buyer-invoices/{id}/preview', [MilkSaleApiController::class, 'invoicesPreview']);
        Route::post('/buyer-invoices/{id}/verify-save', [MilkSaleApiController::class, 'invoicesVerifyAndSave']);
        Route::delete('/buyer-invoices/{id}', [MilkSaleApiController::class, 'invoicesDestroy']);

        // Module C: Drivers, Vehicles & Fleet Advances
        Route::prefix('fleet')->group(function () {
            Route::get('/drivers', [FleetApiController::class, 'driversIndex']);
            Route::post('/drivers', [FleetApiController::class, 'driversStore']);
            Route::put('/drivers/{id}', [FleetApiController::class, 'driversUpdate']);
            Route::delete('/drivers/{id}', [FleetApiController::class, 'driversDestroy']);

            Route::get('/vehicles', [FleetApiController::class, 'vehiclesIndex']);
            Route::post('/vehicles', [FleetApiController::class, 'vehiclesStore']);
            Route::put('/vehicles/{id}', [FleetApiController::class, 'vehiclesUpdate']);
            Route::delete('/vehicles/{id}', [FleetApiController::class, 'vehiclesDestroy']);

            Route::get('/vehicle-advances', [FleetApiController::class, 'advancesIndex']);
            Route::post('/vehicle-advances', [FleetApiController::class, 'advancesStore']);
            Route::post('/vehicle-advances/repay', [FleetApiController::class, 'advancesRepay']);
            Route::post('/vehicle-advances/import', [FleetApiController::class, 'advancesImport']);
            Route::put('/vehicle-advances/{id}', [FleetApiController::class, 'advancesUpdate']);
            Route::delete('/vehicle-advances/{id}', [FleetApiController::class, 'advancesDestroy']);
        });

        // Module D: Products, Purchases, Sales, Inventory, Dealers
        Route::get('/products', [InventoryApiController::class, 'productsIndex']);
        Route::post('/products', [InventoryApiController::class, 'productsStore']);
        Route::put('/products/{id}', [InventoryApiController::class, 'productsUpdate']);
        Route::post('/products/{id}/toggle-stock', [InventoryApiController::class, 'productsToggleStock']);
        Route::post('/products/{id}/quick-stock', [InventoryApiController::class, 'productsQuickStock']);
        Route::delete('/products/{id}', [InventoryApiController::class, 'productsDestroy']);

        Route::get('/categories', [InventoryApiController::class, 'categoriesIndex']);
        Route::post('/categories', [InventoryApiController::class, 'categoriesStore']);
        Route::put('/categories/{id}', [InventoryApiController::class, 'categoriesUpdate']);
        Route::post('/categories/{id}', [InventoryApiController::class, 'categoriesUpdate']);
        Route::delete('/categories/{id}', [InventoryApiController::class, 'categoriesDestroy']);

        Route::get('/purchases', [InventoryApiController::class, 'purchasesIndex']);
        Route::post('/purchases', [InventoryApiController::class, 'purchasesStore']);
        Route::put('/purchases/{id}', [InventoryApiController::class, 'purchasesUpdate']);
        Route::delete('/purchases/{id}', [InventoryApiController::class, 'purchasesDestroy']);

        Route::get('/product-sales', [InventoryApiController::class, 'productSalesIndex']);
        Route::post('/product-sales', [InventoryApiController::class, 'productSalesStore']);
        Route::put('/product-sales/{id}', [InventoryApiController::class, 'productSalesUpdate']);
        Route::post('/product-sales/{id}/mark-paid', [InventoryApiController::class, 'productSalesMarkPaid']);
        Route::delete('/product-sales/{id}', [InventoryApiController::class, 'productSalesDestroy']);

        Route::get('/inventory', [InventoryApiController::class, 'inventoryIndex']);
        Route::post('/inventory/transactions', [InventoryApiController::class, 'inventoryStoreTransaction']);
        Route::get('/inventory/{id}/details', [InventoryApiController::class, 'inventoryProductDetails']);
        Route::put('/inventory/{id}/stock', [InventoryApiController::class, 'inventoryUpdateStock']);
        Route::get('/inventory/bottles', [InventoryApiController::class, 'bottlesIndex']);
        Route::post('/inventory/bottles', [InventoryApiController::class, 'bottlesUpdate']);

        Route::get('/dealers', [InventoryApiController::class, 'dealersIndex']);
        Route::post('/dealers', [InventoryApiController::class, 'dealersStore']);
        Route::put('/dealers/{id}', [InventoryApiController::class, 'dealersUpdate']);
        Route::delete('/dealers/{id}', [InventoryApiController::class, 'dealersDestroy']);
        Route::get('/dealer-payments', [InventoryApiController::class, 'dealerPaymentsIndex']);
        Route::post('/dealer-payments', [InventoryApiController::class, 'dealerPaymentsStore']);
        Route::get('/dealer-payments/transactions/{dealerId}', [InventoryApiController::class, 'dealerTransactions']);

        // Module E & F: Expenses, P&L, POS, Customers & Billing
        Route::get('/expenses', [PosDeliveryApiController::class, 'expensesIndex']);
        Route::post('/expenses', [PosDeliveryApiController::class, 'expensesStore']);
        Route::post('/expenses/categories', [PosDeliveryApiController::class, 'expenseCategoryStore']);
        Route::get('/profit-loss', [PosDeliveryApiController::class, 'profitLoss']);

        Route::get('/pos/hub', [PosDeliveryApiController::class, 'posHub']);
        Route::get('/pos/terminal', [PosDeliveryApiController::class, 'posTerminal']);
        Route::get('/pos/orders', [PosDeliveryApiController::class, 'posOrdersIndex']);
        Route::post('/pos/orders', [PosDeliveryApiController::class, 'posOrdersStore']);
        Route::delete('/pos/orders/{id}', [PosDeliveryApiController::class, 'posOrdersDestroy']);
        Route::get('/pos/cashbook', [PosDeliveryApiController::class, 'posCashbook']);
        Route::post('/pos/cashbook', [PosDeliveryApiController::class, 'posCashbookStore']);

        Route::get('/customers', [PosDeliveryApiController::class, 'customersIndex']);
        Route::post('/customers', [PosDeliveryApiController::class, 'customersStore']);
        Route::get('/customers/{id}', [PosDeliveryApiController::class, 'customersShow']);
        Route::put('/customers/{id}', [PosDeliveryApiController::class, 'customersUpdate']);
        Route::delete('/customers/{id}', [PosDeliveryApiController::class, 'customersDestroy']);
        Route::get('/customer-groups', [PosDeliveryApiController::class, 'customerGroupsIndex']);
        Route::post('/customer-groups', [PosDeliveryApiController::class, 'customerGroupsStore']);
        Route::delete('/customer-groups/{id}', [PosDeliveryApiController::class, 'customerGroupsDestroy']);
        Route::get('/invoices', [PosDeliveryApiController::class, 'invoicesIndex']);
        Route::post('/invoices/generate', [PosDeliveryApiController::class, 'invoicesGenerate']);
        Route::get('/payments', [PosDeliveryApiController::class, 'paymentsIndex']);
        Route::post('/payments', [PosDeliveryApiController::class, 'paymentsStore']);

        // Module G: Delivery, Subscriptions, Vacations, Bookings, Load/Unload, Dispatch
        Route::get('/delivery/board', [PosDeliveryApiController::class, 'deliveryBoard']);
        Route::post('/delivery/generate', [PosDeliveryApiController::class, 'deliveryGenerateSchedule']);
        Route::post('/delivery/bulk-deliver', [PosDeliveryApiController::class, 'deliveryBulkDeliver']);
        Route::post('/delivery/customer/{customerId}/deliver', [PosDeliveryApiController::class, 'deliveryDeliverCustomer']);
        Route::post('/delivery/customer/{customerId}/undo', [PosDeliveryApiController::class, 'deliveryUndoCustomer']);
        Route::post('/delivery/customer/{customerId}/skip', [PosDeliveryApiController::class, 'deliverySkipCustomer']);
        Route::get('/delivery/routes', [PosDeliveryApiController::class, 'deliveryRoutesIndex']);
        Route::post('/delivery/routes', [PosDeliveryApiController::class, 'deliveryRoutesStore']);
        Route::post('/delivery/boys', [PosDeliveryApiController::class, 'deliveryBoysStore']);

        Route::get('/subscriptions', [PosDeliveryApiController::class, 'subscriptionsIndex']);
        Route::post('/subscriptions', [PosDeliveryApiController::class, 'subscriptionsStore']);
        Route::post('/subscriptions/{id}/toggle-pause', [PosDeliveryApiController::class, 'subscriptionsTogglePause']);
        Route::delete('/subscriptions/{id}', [PosDeliveryApiController::class, 'subscriptionsDestroy']);

        Route::get('/vacations', [PosDeliveryApiController::class, 'vacationsIndex']);
        Route::post('/vacations', [PosDeliveryApiController::class, 'vacationsStore']);
        Route::post('/vacations/cancel-range', [PosDeliveryApiController::class, 'vacationsCancelRange']);
        Route::delete('/vacations/{id}', [PosDeliveryApiController::class, 'vacationsDestroy']);

        Route::get('/bookings', [PosDeliveryApiController::class, 'bookingsIndex']);
        Route::post('/bookings', [PosDeliveryApiController::class, 'bookingsStore']);

        Route::get('/load-unload', [PosDeliveryApiController::class, 'loadUnloadIndex']);
        Route::post('/load-unload', [PosDeliveryApiController::class, 'loadUnloadStore']);
        Route::delete('/load-unload/{id}', [PosDeliveryApiController::class, 'loadUnloadDestroy']);

        Route::get('/dispatch', [PosDeliveryApiController::class, 'dispatchIndex']);
        Route::post('/dispatch', [PosDeliveryApiController::class, 'dispatchStore']);
        Route::put('/dispatch/{id}', [PosDeliveryApiController::class, 'dispatchUpdate']);
        Route::delete('/dispatch/{id}', [PosDeliveryApiController::class, 'dispatchDestroy']);

        // Module H, I & J: Staff, Reports, Settings, Users, Audit, Support, SMS
        Route::get('/staff', [AdminReportsApiController::class, 'staffIndex']);
        Route::post('/staff', [AdminReportsApiController::class, 'staffStore']);
        Route::put('/staff/{id}', [AdminReportsApiController::class, 'staffUpdate']);
        Route::delete('/staff/{id}', [AdminReportsApiController::class, 'staffDestroy']);
        Route::get('/staff/attendance', [AdminReportsApiController::class, 'staffAttendanceIndex']);
        Route::post('/staff/attendance', [AdminReportsApiController::class, 'staffAttendanceSave']);
        Route::get('/staff/advances', [AdminReportsApiController::class, 'staffAdvancesIndex']);
        Route::post('/staff/advances', [AdminReportsApiController::class, 'staffAdvancesStore']);
        Route::get('/staff/salaries', [AdminReportsApiController::class, 'staffSalariesIndex']);
        Route::post('/staff/salaries/generate', [AdminReportsApiController::class, 'staffSalariesGenerate']);

        Route::get('/reports/catalog', [AdminReportsApiController::class, 'reportsCatalog']);
        Route::get('/reports/{slug}', [AdminReportsApiController::class, 'reportData']);

        Route::get('/settings', [AdminReportsApiController::class, 'settingsIndex']);
        Route::post('/settings', [AdminReportsApiController::class, 'settingsUpdate']);
        Route::get('/settings/center-info', [AdminReportsApiController::class, 'centerInfoIndex']);
        Route::post('/settings/center-info', [AdminReportsApiController::class, 'centerInfoSave']);
        Route::post('/settings/center-info/add-user', [AdminReportsApiController::class, 'centerInfoAddUser']);

        Route::get('/users', [AdminReportsApiController::class, 'usersIndex']);
        Route::post('/users', [AdminReportsApiController::class, 'usersStore']);
        Route::get('/audit-logs', [AdminReportsApiController::class, 'auditLogsIndex']);

        Route::get('/support', [AdminReportsApiController::class, 'supportIndex']);
        Route::post('/support', [AdminReportsApiController::class, 'supportStore']);
        Route::get('/support/{id}', [AdminReportsApiController::class, 'supportShow']);
        Route::post('/support/{id}/reply', [AdminReportsApiController::class, 'supportReply']);

        Route::get('/sms', [AdminReportsApiController::class, 'smsIndex']);
        Route::post('/sms/send', [AdminReportsApiController::class, 'smsSend']);

        // SuperAdmin Endpoints
        Route::prefix('superadmin')->group(function () {
            Route::get('/dairies', [AdminReportsApiController::class, 'saDairiesIndex']);
            Route::post('/dairies', [AdminReportsApiController::class, 'saDairiesStore']);
            Route::put('/dairies/{id}', [AdminReportsApiController::class, 'saDairiesUpdate']);
            Route::delete('/dairies/{id}', [AdminReportsApiController::class, 'saDairiesDestroy']);

            Route::get('/users', [AdminReportsApiController::class, 'saUsersIndex']);
            Route::post('/users', [AdminReportsApiController::class, 'saUsersStore']);
            Route::put('/users/{id}', [AdminReportsApiController::class, 'saUsersUpdate']);
            Route::delete('/users/{id}', [AdminReportsApiController::class, 'saUsersDestroy']);

            Route::get('/subscriptions', [AdminReportsApiController::class, 'saSubscriptionsIndex']);
            Route::post('/subscriptions/assign/{dairyId}', [AdminReportsApiController::class, 'saSubscriptionsAssign']);
            Route::put('/subscriptions/module-price/{moduleId}', [AdminReportsApiController::class, 'saSubscriptionsUpdatePrice']);

            Route::get('/payments', [AdminReportsApiController::class, 'saPaymentsIndex']);
            Route::post('/payments', [AdminReportsApiController::class, 'saPaymentsStore']);
            Route::delete('/payments/{id}', [AdminReportsApiController::class, 'saPaymentsDestroy']);
        });
    });

    // Dedicated Farmer Mobile App APIs (`/api/v1/farmer/...` and `/api/farmer/...`)
    require __DIR__ . '/farmer_api.php';

    // Dedicated Customer Mobile App APIs (`/api/v1/customer/...` and `/api/customer/...`)
    require __DIR__ . '/customer_api.php';

    // Dedicated Driver Mobile App APIs (`/api/v1/driver/...` and `/api/driver/...`)
    require __DIR__ . '/driver_api.php';
};

// Versioned API (`/api/v1/...`)
Route::prefix('v1')->group($registerProcurementRoutes);

// Root alias (`/api/...`)
$registerProcurementRoutes();

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
