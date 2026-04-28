<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Api\ReceiptController;
use App\Http\Middleware\AuthenticateWithToken;

// Root redirect
Route::get('/', fn() => redirect('/login'));

// Auth
Route::get('/login', fn() => Inertia::render('Auth/Login'))->name('login');

// Receipt — autentikasi via query token (harus sebelum group lain)
Route::get('/receipts/{payment}/download', [ReceiptController::class, 'generate'])
    ->middleware(AuthenticateWithToken::class)
    ->name('receipt.download');

Route::get('/receipts/{payment}/preview', [ReceiptController::class, 'preview'])
    ->middleware(AuthenticateWithToken::class)
    ->name('receipt.preview');

// Dashboard shared (redirect berdasarkan role di Vue)
Route::get('/dashboard',           fn() => Inertia::render('Shared/Dashboard'));

// Warga
Route::get('/warga/dashboard', fn() => Inertia::render('Warga/Dashboard'));
Route::get('/bills',           fn() => Inertia::render('Warga/Bills'));
Route::get('/payments',        fn() => Inertia::render('Warga/Payments'));
Route::get('/complaints',      fn() => Inertia::render('Warga/Complaints'));
Route::get('/vendors',         fn() => Inertia::render('Warga/Vendors'));

// Bendahara
Route::get('/bendahara/dashboard', fn() => Inertia::render('Bendahara/Dashboard'));
Route::get('/bendahara/payments',  fn() => Inertia::render('Bendahara/Payments'));
Route::get('/bendahara/reports',   fn() => Inertia::render('Bendahara/Reports'));

// Pengurus
Route::get('/pengurus/dashboard', fn() => Inertia::render('Pengurus/Dashboard'));
Route::get('/admin/bills',        fn() => Inertia::render('Pengurus/Bills'));
Route::get('/admin/complaints',   fn() => Inertia::render('Pengurus/Complaints'));
Route::get('/admin/users',        fn() => Inertia::render('Pengurus/Users'));
Route::get('/admin/vendors',      fn() => Inertia::render('Pengurus/Vendors'));
Route::get('/admin/pricing',      fn() => Inertia::render('Pengurus/Pricing'));
Route::get('/admin/reports',      fn() => Inertia::render('Pengurus/Reports'));

// Satpam
Route::get('/satpam/emergency', fn() => Inertia::render('Satpam/Emergency'));
Route::get('/emergency',        fn() => Inertia::render('Satpam/Emergency'));

// Vendor
Route::get('/vendor/dashboard', fn() => Inertia::render('Vendor/Dashboard'));
Route::get('/vendor/orders',    fn() => Inertia::render('Vendor/Orders'));
Route::get('/vendor/profile',   fn() => Inertia::render('Vendor/Profile'));