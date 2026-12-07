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
use App\Http\Controllers\User\BookingController as UserBookingController;
use App\Http\Controllers\User\HomeController;
use App\Http\Controllers\User\PropertyController as UserPropertyController;
use App\Http\Controllers\User\SitemapController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| User Portal Routes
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
| Admin Portal Routes (Single Owner Only)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));

    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');

    Route::middleware(['auth', 'role:owner'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('properties', AdminPropertyController::class)->except(['show']);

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
        Route::put('/settings/profile', [AdminSettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/settings/password', [AdminSettingsController::class, 'updatePassword'])->name('settings.password');
    });
});
