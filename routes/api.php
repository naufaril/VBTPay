<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\EmergencyController;
use App\Http\Controllers\Api\VendorController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PricingRuleController;

// Public
Route::post('/login',    [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    // Dashboard
    Route::get('/dashboard',      [BillController::class, 'dashboard']);
    Route::get('/admin/overview', [DashboardController::class, 'adminOverview']);

    // ===== TAGIHAN =====
    // Spesifik dulu sebelum {bill}
    Route::get('/bills/all',              [BillController::class, 'indexAll']);
    Route::post('/bills/generate',        [BillController::class, 'generateMonthly']);
    // Generic
    Route::get('/bills',                  [BillController::class, 'index']);
    Route::post('/bills',                 [BillController::class, 'store']);
    // Parameter
    Route::get('/bills/{bill}',           [BillController::class, 'show']);
    Route::patch('/bills/{bill}/waive',   [BillController::class, 'waive']);

    // ===== PEMBAYARAN =====
    Route::get('/payments',                      [PaymentController::class, 'index']);
    Route::post('/payments',                     [PaymentController::class, 'store']);
    Route::get('/payments/{payment}',            [PaymentController::class, 'show']);
    Route::patch('/payments/{payment}/validate', [PaymentController::class, 'confirmPayment']);

    // ===== KELUHAN =====
    // Spesifik dulu sebelum {complaint}
    Route::get('/complaints/all',          [ComplaintController::class, 'indexAll']);
    // Generic
    Route::get('/complaints',              [ComplaintController::class, 'index']);
    Route::post('/complaints',             [ComplaintController::class, 'store']);
    // Parameter
    Route::get('/complaints/{complaint}',           [ComplaintController::class, 'show']);
    Route::put('/complaints/{complaint}',           [ComplaintController::class, 'update']);
    Route::delete('/complaints/{complaint}',        [ComplaintController::class, 'destroy']);
    Route::patch('/complaints/{complaint}/status',  [ComplaintController::class, 'updateStatus']);
    Route::patch('/complaints/{complaint}/rate',    [ComplaintController::class, 'rate']);

    // ===== DARURAT =====
    Route::post('/emergency/trigger',              [EmergencyController::class, 'trigger']);
    Route::get('/emergency',                       [EmergencyController::class, 'index']);
    Route::patch('/emergency/{emergency}/respond', [EmergencyController::class, 'respond']);
    Route::patch('/emergency/{emergency}/resolve', [EmergencyController::class, 'resolve']);

    // ===== VENDOR =====
    // Spesifik dulu sebelum {vendor}
    Route::get('/vendors/all',             [VendorController::class, 'indexAll']);
    Route::get('/vendor/profile',          [VendorController::class, 'getProfile']);
    Route::put('/vendor/profile',          [VendorController::class, 'updateProfile']);
    // Generic
    Route::get('/vendors',                 [VendorController::class, 'index']);
    Route::post('/vendors',                [VendorController::class, 'store']);
    // Parameter
    Route::put('/vendors/{vendor}',        [VendorController::class, 'update']);

    // ===== VENDOR ORDERS =====
    // Spesifik dulu sebelum {order}
    Route::get('/vendor-orders/my',              [VendorController::class, 'myOrders']);
    Route::get('/vendor-orders/my-vendor',       [VendorController::class, 'vendorOrders']);
    // Generic
    Route::post('/vendor-orders',                [VendorController::class, 'createOrder']);
    // Parameter
    Route::patch('/vendor-orders/{order}/status',[VendorController::class, 'updateOrderStatus']);

    // ===== NOTIFIKASI =====
    // Spesifik dulu
    Route::get('/notifications/unread-count',  [NotificationController::class, 'unreadCount']);
    Route::patch('/notifications/read-all',    [NotificationController::class, 'markAllRead']);
    // Generic
    Route::get('/notifications',               [NotificationController::class, 'index']);
    // Parameter
    Route::patch('/notifications/{id}/read',   [NotificationController::class, 'markRead']);

    // ===== USERS =====
    Route::get('/users',            [UserController::class, 'index']);
    Route::post('/users',           [UserController::class, 'store']);
    Route::get('/users/{user}',     [UserController::class, 'show']);
    Route::put('/users/{user}',     [UserController::class, 'update']);
    Route::delete('/users/{user}',  [UserController::class, 'destroy']);
    Route::get('/roles',            [UserController::class, 'roles']);

    // ===== PRICING =====
    Route::get('/pricing-rules',                      [PricingRuleController::class, 'index']);
    Route::post('/pricing-rules',                     [PricingRuleController::class, 'store']);
    Route::get('/pricing-rules/{pricingRule}',        [PricingRuleController::class, 'show']);
    Route::put('/pricing-rules/{pricingRule}',        [PricingRuleController::class, 'update']);
    Route::delete('/pricing-rules/{pricingRule}',     [PricingRuleController::class, 'destroy']);

    // ===== LAPORAN =====
    Route::get('/reports/collection', [DashboardController::class, 'collectionReport']);

    // Tambahkan di dalam auth:sanctum group
Route::get('/vendor-orders/all', [VendorController::class, 'allOrders']);
Route::delete('/vendors/{vendor}', [VendorController::class, 'destroy']);
});