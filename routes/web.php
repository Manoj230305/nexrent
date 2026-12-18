<?php

use App\Http\Controllers\Admin\BookingRequestController as AdminBookingRequestController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\RentController as AdminRentController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\TenantController as AdminTenantController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\SuperAdminAuthController;
use App\Http\Controllers\SuperAdmin\BookingController as SuperAdminBookingController;
use App\Http\Controllers\SuperAdmin\CustomerController as SuperAdminCustomerController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\OwnerController as SuperAdminOwnerController;
use App\Http\Controllers\SuperAdmin\PropertyController as SuperAdminPropertyController;
use App\Http\Controllers\SuperAdmin\ReportController as SuperAdminReportController;
use App\Http\Controllers\SuperAdmin\SettingsController as SuperAdminSettingsController;
use App\Http\Controllers\User\BookingController as UserBookingController;
use App\Http\Controllers\User\HomeController;
use App\Http\Controllers\User\PropertyController as UserPropertyController;
use App\Http\Controllers\User\SitemapController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Level 3: Common User Portal Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/storage/properties/{filename}', function (string $filename) {
    $diskPath = 'properties/' . $filename;
    if (str_contains($filename, '..') || ! Storage::disk('public')->exists($diskPath)) {
        abort(404);
    }

    return response()->file(Storage::disk('public')->path($diskPath), [
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('filename', '[A-Za-z0-9._-]+')->name('storage.property-image');
Route::get('/properties', [UserPropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/{property}/{slug?}', [UserPropertyController::class, 'show'])
    ->whereNumber('property')
    ->name('properties.show');

// Customer Authentication
Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:register')->name('register.submit');
Route::post('/logout', [CustomerAuthController::class, 'logout'])->middleware('auth')->name('logout');

// Customer-only Booking Routes
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/booking/{property?}', [UserBookingController::class, 'create'])->name('booking.create');
    Route::post('/booking/{property}', [UserBookingController::class, 'store'])->middleware('throttle:booking')->name('booking.store');
    Route::get('/booking-success/{bookingRequest}', [UserBookingController::class, 'success'])->name('booking.success');
});

/*
|--------------------------------------------------------------------------
| Level 2: Owner Admin Portal Routes (Multi-Owner, Strictly Isolated)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));

    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
    Route::get('/register', [AdminAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AdminAuthController::class, 'register'])->middleware('throttle:register')->name('register.submit');

    Route::middleware(['auth', 'role:owner'])->group(function () {
        Route::get('/account-status', [AdminAuthController::class, 'accountStatus'])->name('account-status');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    });

    Route::middleware(['auth', 'role:owner', 'owner.approved'])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('properties', AdminPropertyController::class)->except(['show']);
        Route::patch('/properties/{property}/archive', [AdminPropertyController::class, 'archive'])->name('properties.archive');
        Route::patch('/properties/{property}/restore', [AdminPropertyController::class, 'restore'])->name('properties.restore');

        Route::get('/bookings', [AdminBookingRequestController::class, 'index'])->name('bookings.index');
        Route::patch('/bookings/{bookingRequest}/approve', [AdminBookingRequestController::class, 'approve'])->name('bookings.approve');
        Route::patch('/bookings/{bookingRequest}/reject', [AdminBookingRequestController::class, 'reject'])->name('bookings.reject');

        Route::resource('tenants', AdminTenantController::class)->except(['show']);
        Route::patch('/tenants/{tenant}/end-tenancy', [AdminTenantController::class, 'endTenancy'])->name('tenants.end-tenancy');

        Route::get('/rent', [AdminRentController::class, 'index'])->name('rent.index');
        Route::post('/rent/generate', [AdminRentController::class, 'generateCycle'])->name('rent.generate');
        Route::post('/rent/records', [AdminRentController::class, 'storeRecord'])->name('rent.records.store');
        Route::post('/rent/payments', [AdminRentController::class, 'recordPayment'])->name('rent.payments.store');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [AdminReportController::class, 'exportCsv'])->name('reports.export');

        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/business', [AdminSettingsController::class, 'updateBusiness'])->name('settings.business');
        Route::put('/settings/profile', [AdminSettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/settings/password', [AdminSettingsController::class, 'updatePassword'])->name('settings.password');
    });
});

/*
|--------------------------------------------------------------------------
| Level 1: Super Admin Portal Routes (NexGenDev Platform Governance)
|--------------------------------------------------------------------------
*/
Route::prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('super-admin.dashboard'));

    Route::get('/login', [SuperAdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [SuperAdminAuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');

    Route::middleware(['auth', 'role:super_admin'])->group(function () {
        Route::post('/logout', [SuperAdminAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/owners', [SuperAdminOwnerController::class, 'index'])->name('owners.index');
        Route::get('/owners/create', [SuperAdminOwnerController::class, 'create'])->name('owners.create');
        Route::post('/owners', [SuperAdminOwnerController::class, 'store'])->name('owners.store');
        Route::get('/owners/{owner}', [SuperAdminOwnerController::class, 'show'])->whereNumber('owner')->name('owners.show');
        Route::get('/owners/{owner}/edit', [SuperAdminOwnerController::class, 'edit'])->whereNumber('owner')->name('owners.edit');
        Route::put('/owners/{owner}', [SuperAdminOwnerController::class, 'update'])->whereNumber('owner')->name('owners.update');
        Route::patch('/owners/{owner}/approve', [SuperAdminOwnerController::class, 'approve'])->whereNumber('owner')->name('owners.approve');
        Route::patch('/owners/{owner}/reject', [SuperAdminOwnerController::class, 'reject'])->whereNumber('owner')->name('owners.reject');
        Route::patch('/owners/{owner}/toggle-status', [SuperAdminOwnerController::class, 'toggleStatus'])->whereNumber('owner')->name('owners.toggle-status');

        Route::get('/properties', [SuperAdminPropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/{property}', [SuperAdminPropertyController::class, 'show'])->whereNumber('property')->name('properties.show');
        Route::patch('/properties/{property}/approve', [SuperAdminPropertyController::class, 'approve'])->whereNumber('property')->name('properties.approve');
        Route::patch('/properties/{property}/reject', [SuperAdminPropertyController::class, 'reject'])->whereNumber('property')->name('properties.reject');
        Route::patch('/properties/{property}/toggle-active', [SuperAdminPropertyController::class, 'toggleActive'])->whereNumber('property')->name('properties.toggle-active');

        Route::get('/bookings', [SuperAdminBookingController::class, 'index'])->name('bookings.index');

        Route::get('/customers', [SuperAdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [SuperAdminCustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
        Route::patch('/customers/{customer}/toggle-status', [SuperAdminCustomerController::class, 'toggleStatus'])->whereNumber('customer')->name('customers.toggle-status');

        Route::get('/reports', [SuperAdminReportController::class, 'index'])->name('reports.index');

        Route::get('/settings', [SuperAdminSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/platform', [SuperAdminSettingsController::class, 'updatePlatform'])->name('settings.platform');
        Route::put('/settings/profile', [SuperAdminSettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/settings/password', [SuperAdminSettingsController::class, 'updatePassword'])->name('settings.password');
    });
});
