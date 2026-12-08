<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Customer\CustomerAuthApiController;
use App\Http\Controllers\Api\Customer\CustomerPortalApiController;
use App\Http\Controllers\Api\Customer\CustomerCatalogApiController;
use App\Http\Controllers\Api\Customer\CustomerBillingApiController;
use App\Http\Controllers\Api\Customer\CustomerServicesApiController;

/*
|--------------------------------------------------------------------------
| Customer Mobile Application API Routes
|--------------------------------------------------------------------------
|
| Dedicated, customer-scoped endpoints under `/api/v1/customer/...` (and `/api/customer/...`).
| All protected routes enforce `role === 'customer'` and strict ownership via `user_id`.
|
*/

Route::prefix('customer')->group(function () {
    // Public Customer Authentication (Phone/Email + Password)
    Route::post('/auth/login', [CustomerAuthApiController::class, 'login']);

    // Protected Customer Portal Routes
    Route::middleware('auth:sanctum')->group(function () {
        // Auth & Account
        Route::get('/auth/me', [CustomerAuthApiController::class, 'me']);
        Route::put('/auth/change-password', [CustomerAuthApiController::class, 'changePassword']);
        Route::post('/auth/logout', [CustomerAuthApiController::class, 'logout']);

        // Dashboard, Profile & Addresses
        Route::get('/dashboard', [CustomerPortalApiController::class, 'dashboard']);
        Route::get('/profile', [CustomerPortalApiController::class, 'profile']);
        Route::post('/profile', [CustomerPortalApiController::class, 'updateProfile']);
        Route::get('/addresses', [CustomerPortalApiController::class, 'addresses']);
        Route::post('/addresses', [CustomerPortalApiController::class, 'storeAddress']);
        Route::put('/addresses/{id}', [CustomerPortalApiController::class, 'updateAddress']);
        Route::delete('/addresses/{id}', [CustomerPortalApiController::class, 'deleteAddress']);

        // Deliveries, Subscriptions & Vacations
        Route::get('/deliveries', [CustomerPortalApiController::class, 'deliveries']);
        Route::get('/subscriptions', [CustomerPortalApiController::class, 'subscriptions']);
        Route::post('/subscriptions', [CustomerPortalApiController::class, 'storeSubscription']);
        Route::put('/subscriptions/{id}', [CustomerPortalApiController::class, 'updateSubscription']);
        Route::post('/subscriptions/{id}/toggle-pause', [CustomerPortalApiController::class, 'togglePauseSubscription']);
        Route::delete('/subscriptions/{id}', [CustomerPortalApiController::class, 'cancelSubscription']);
        Route::get('/vacations', [CustomerPortalApiController::class, 'vacations']);
        Route::post('/vacations', [CustomerPortalApiController::class, 'storeVacation']);
        Route::delete('/vacations/{id}', [CustomerPortalApiController::class, 'deleteVacation']);

        // Product Catalog, One-Time Bookings & POS Orders
        Route::get('/products', [CustomerCatalogApiController::class, 'products']);
        Route::get('/bookings', [CustomerCatalogApiController::class, 'bookings']);
        Route::post('/bookings', [CustomerCatalogApiController::class, 'storeBooking']);
        Route::post('/bookings/{id}/cancel', [CustomerCatalogApiController::class, 'cancelBooking']);
        Route::get('/pos-orders', [CustomerCatalogApiController::class, 'posOrders']);

        // Invoices, Payments, Passbook (Ledger) & Bottles
        Route::get('/invoices', [CustomerBillingApiController::class, 'invoices']);
        Route::get('/invoices/{id}', [CustomerBillingApiController::class, 'invoiceShow']);
        Route::get('/payments', [CustomerBillingApiController::class, 'payments']);
        Route::get('/passbook', [CustomerBillingApiController::class, 'passbook']);
        Route::get('/bottles', [CustomerBillingApiController::class, 'bottles']);

        // Notifications & Support Tickets
        Route::get('/notifications', [CustomerServicesApiController::class, 'notifications']);
        Route::post('/notifications/{id}/read', [CustomerServicesApiController::class, 'markNotificationRead']);
        Route::get('/support', [CustomerServicesApiController::class, 'supportIndex']);
        Route::post('/support', [CustomerServicesApiController::class, 'supportStore']);
        Route::get('/support/{id}', [CustomerServicesApiController::class, 'supportShow']);
        Route::post('/support/{id}/reply', [CustomerServicesApiController::class, 'supportReply']);
    });
});
