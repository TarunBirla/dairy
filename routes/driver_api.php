<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Driver\DriverAuthApiController;
use App\Http\Controllers\Api\Driver\DriverPortalApiController;
use App\Http\Controllers\Api\Driver\DriverDeliveryApiController;
use App\Http\Controllers\Api\Driver\DriverLogisticsApiController;
use App\Http\Controllers\Api\Driver\DriverFinanceApiController;
use App\Http\Controllers\Api\Driver\DriverServicesApiController;

/*
|--------------------------------------------------------------------------
| Driver / Delivery Mobile Application API Routes
|--------------------------------------------------------------------------
|
| Dedicated, driver-scoped endpoints under `/api/v1/driver/...` (and `/api/driver/...`).
| All protected routes enforce `role in ['driver', 'delivery_boy']` and strict ownership scoping.
|
*/

Route::prefix('driver')->group(function () {
    // Public Driver Authentication (Phone + Password)
    Route::post('/auth/login', [DriverAuthApiController::class, 'login']);

    // Protected Driver Portal Routes
    Route::middleware('auth:sanctum')->group(function () {
        // Auth & Account
        Route::get('/auth/me', [DriverAuthApiController::class, 'me']);
        Route::put('/auth/change-password', [DriverAuthApiController::class, 'changePassword']);
        Route::post('/auth/fcm-token', [DriverAuthApiController::class, 'updateFcmToken']);
        Route::delete('/auth/fcm-token', [DriverAuthApiController::class, 'clearFcmToken']);
        Route::post('/auth/logout', [DriverAuthApiController::class, 'logout']);

        // Dashboard, Profile & Attendance
        Route::get('/dashboard', [DriverPortalApiController::class, 'dashboard']);
        Route::get('/profile', [DriverPortalApiController::class, 'profile']);
        Route::post('/profile', [DriverPortalApiController::class, 'updateProfile']);
        Route::get('/attendance', [DriverPortalApiController::class, 'attendance']);
        Route::post('/attendance/check-in', [DriverPortalApiController::class, 'checkIn']);
        Route::post('/attendance/check-out', [DriverPortalApiController::class, 'checkOut']);

        // Doorstep Delivery Run & Bottle Tracking
        Route::get('/deliveries/board', [DriverDeliveryApiController::class, 'board']);
        Route::post('/deliveries/bulk-deliver', [DriverDeliveryApiController::class, 'bulkDeliver']);
        Route::post('/deliveries/{customerId}/deliver', [DriverDeliveryApiController::class, 'deliverCustomer']);
        Route::post('/deliveries/{customerId}/skip', [DriverDeliveryApiController::class, 'skipCustomer']);
        Route::post('/deliveries/{customerId}/undo', [DriverDeliveryApiController::class, 'undoCustomer']);
        Route::post('/deliveries/{customerId}/bottles', [DriverDeliveryApiController::class, 'recordBottles']);

        // Vehicle Load/Unload & Milk Dispatches
        Route::get('/loads', [DriverLogisticsApiController::class, 'loads']);
        Route::post('/loads/return', [DriverLogisticsApiController::class, 'storeReturnLoad']);
        Route::get('/dispatches', [DriverLogisticsApiController::class, 'dispatches']);
        Route::post('/dispatches/{id}/status', [DriverLogisticsApiController::class, 'updateDispatchStatus']);

        // Cash Summary, Vehicle/Staff Advances & Expenses
        Route::get('/cash-summary', [DriverFinanceApiController::class, 'cashSummary']);
        Route::get('/advances', [DriverFinanceApiController::class, 'advances']);
        Route::get('/expenses', [DriverFinanceApiController::class, 'expenses']);
        Route::post('/expenses', [DriverFinanceApiController::class, 'storeExpense']);

        // Notifications & Support
        Route::get('/notifications', [DriverServicesApiController::class, 'notifications']);
        Route::post('/notifications/read-all', [DriverServicesApiController::class, 'markAllNotificationsRead']);
        Route::post('/notifications/{id}/read', [DriverServicesApiController::class, 'markNotificationRead']);

        Route::get('/support', [DriverServicesApiController::class, 'supportIndex']);
        Route::post('/support', [DriverServicesApiController::class, 'supportStore']);
        Route::get('/support/{id}', [DriverServicesApiController::class, 'supportShow']);
        Route::post('/support/{id}/reply', [DriverServicesApiController::class, 'supportReply']);
    });
});
