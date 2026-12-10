<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Farmer\FarmerAuthApiController;
use App\Http\Controllers\Api\Farmer\FarmerPortalApiController;
use App\Http\Controllers\Api\Farmer\FarmerFinanceApiController;
use App\Http\Controllers\Api\Farmer\FarmerServicesApiController;

/*
|--------------------------------------------------------------------------
| Farmer Mobile Application API Routes
|--------------------------------------------------------------------------
|
| Dedicated, farmer-scoped endpoints under `/api/v1/farmer/...` (and `/api/farmer/...`).
| All protected routes enforce `role === 'farmer'` and strict ownership via `user_id`.
|
*/

Route::prefix('farmer')->group(function () {
    // Public Farmer Authentication (Phone + Password)
    Route::post('/auth/login', [FarmerAuthApiController::class, 'login']);

    // Protected Farmer Portal Routes
    Route::middleware('auth:sanctum')->group(function () {
        // Auth & Account
        Route::get('/auth/me', [FarmerAuthApiController::class, 'me']);
        Route::put('/auth/change-password', [FarmerAuthApiController::class, 'changePassword']);
        Route::post('/auth/fcm-token', [FarmerAuthApiController::class, 'updateFcmToken']);
        Route::delete('/auth/fcm-token', [FarmerAuthApiController::class, 'clearFcmToken']);
        Route::post('/auth/logout', [FarmerAuthApiController::class, 'logout']);

        // Dashboard & Profile
        Route::get('/dashboard', [FarmerPortalApiController::class, 'dashboard']);
        Route::get('/profile', [FarmerPortalApiController::class, 'profile']);
        Route::post('/profile', [FarmerPortalApiController::class, 'updateProfile']);
        Route::post('/profile/bank-update-request', [FarmerPortalApiController::class, 'requestBankUpdate']);

        // Daily Milk Collections & Slips
        Route::get('/collections', [FarmerPortalApiController::class, 'collections']);
        Route::get('/collections/{id}/slip', [FarmerPortalApiController::class, 'collectionSlip']);

        // Rate Chart & Live Calculator
        Route::get('/rate-chart', [FarmerPortalApiController::class, 'rateChart']);
        Route::post('/calculate-rate', [FarmerPortalApiController::class, 'calculateRate']);

        // Passbook, Invoices, Settlements, Advances & Wallet
        Route::get('/passbook', [FarmerFinanceApiController::class, 'passbook']);
        Route::get('/invoices', [FarmerFinanceApiController::class, 'invoices']);
        Route::get('/invoices/{id}', [FarmerFinanceApiController::class, 'invoiceShow']);
        Route::get('/settlements', [FarmerFinanceApiController::class, 'settlements']);
        Route::get('/advances', [FarmerFinanceApiController::class, 'advances']);
        Route::get('/wallet', [FarmerFinanceApiController::class, 'wallet']);

        // Cattle Feed / Products, Emergency Fund Requests, Support & Notifications
        Route::get('/products', [FarmerServicesApiController::class, 'products']);
        Route::get('/product-sales', [FarmerServicesApiController::class, 'productSales']);
        Route::post('/product-orders', [FarmerServicesApiController::class, 'storeProductOrder']);

        Route::get('/emergency-requests', [FarmerServicesApiController::class, 'emergencyRequests']);
        Route::post('/emergency-requests', [FarmerServicesApiController::class, 'storeEmergencyRequest']);

        Route::get('/support', [FarmerServicesApiController::class, 'supportIndex']);
        Route::post('/support', [FarmerServicesApiController::class, 'supportStore']);
        Route::get('/support/{id}', [FarmerServicesApiController::class, 'supportShow']);
        Route::post('/support/{id}/reply', [FarmerServicesApiController::class, 'supportReply']);

        Route::get('/notifications', [FarmerServicesApiController::class, 'notifications']);
        Route::post('/notifications/read-all', [FarmerServicesApiController::class, 'markAllNotificationsRead']);
        Route::post('/notifications/{id}/read', [FarmerServicesApiController::class, 'markNotificationRead']);
        Route::delete('/notifications/{id}', [FarmerServicesApiController::class, 'deleteNotification']);
        Route::delete('/notifications', [FarmerServicesApiController::class, 'clearAllNotifications']);
    });
});
