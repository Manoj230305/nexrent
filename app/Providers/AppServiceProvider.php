<?php

namespace App\Providers;

use App\Models\BookingRequest;
use App\Models\OwnerProfile;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\RentRecord;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by($email . '|' . $request->ip()),
                Limit::perMinute(15)->by($request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('booking', function (Request $request) {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        View::composer(['layouts.user', 'user.*'], function ($view) {
            $platformName = PlatformSetting::getValue('platform_name', 'NexRent');
            $supportEmail = PlatformSetting::getValue('support_email', config('app.contact.email', 'chiwakumar1972@gmail.com'));
            $rawMobile = trim((string) (PlatformSetting::getValue('support_phone') ?: config('app.contact.mobile') ?: '9842694134'));

            if ($rawMobile !== '' && ! str_starts_with($rawMobile, '+')) {
                $digits = preg_replace('/\D+/', '', $rawMobile);
                if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                    $rawMobile = '+91 ' . substr($digits, 2);
                } elseif (strlen($digits) === 10) {
                    $rawMobile = '+91 ' . $digits;
                } else {
                    $rawMobile = '+91 ' . $rawMobile;
                }
            }

            $ownerInfo = [
                'name' => config('app.contact.name') ?: ($platformName . ' Support'),
                'email' => $supportEmail,
                'mobile' => $rawMobile,
            ];

            $view->with('ownerInfo', $ownerInfo);
            $view->with('platformName', $platformName);
        });

        View::composer(['layouts.admin', 'admin.*'], function ($view) {
            if (! Auth::check() || ! Auth::user()->isOwner()) {
                return;
            }

            if (! Schema::hasTable('rent_records') || ! Schema::hasTable('booking_requests')) {
                return;
            }

            $ownerId = Auth::user()->ownerAccountId();
            $currentCycle = now()->format('Y-m');
            $unpaidRentCount = RentRecord::forOwner($ownerId)
                ->whereIn('status', ['Pending', 'Partial', 'Overdue'])
                ->count();
            $pendingBookingsCount = BookingRequest::forOwner($ownerId)
                ->where('status', 'Pending')
                ->count();

            $overdueRecords = RentRecord::forOwner($ownerId)
                ->with(['tenant', 'property'])
                ->where('status', 'Overdue')
                ->latest('due_date')
                ->take(3)
                ->get();

            $pendingBookings = BookingRequest::forOwner($ownerId)
                ->with('property')
                ->where('status', 'Pending')
                ->latest()
                ->take(3)
                ->get();

            $view->with('adminShell', [
                'currentCycle' => $currentCycle,
                'unpaidRentCount' => $unpaidRentCount,
                'pendingBookingsCount' => $pendingBookingsCount,
                'overdueRecords' => $overdueRecords,
                'pendingBookings' => $pendingBookings,
            ]);
        });

        View::composer(['layouts.super-admin', 'super-admin.*'], function ($view) {
            if (! Auth::check() || ! Auth::user()->isSuperAdmin()) {
                return;
            }

            $pendingOwnersCount = Schema::hasTable('owner_profiles')
                ? OwnerProfile::where('approval_status', 'pending')->count()
                : 0;
            $pendingListingsCount = Schema::hasTable('properties')
                ? Property::notArchived()->where('listing_status', 'pending')->count()
                : 0;

            $view->with('superAdminShell', [
                'pendingOwnersCount' => $pendingOwnersCount,
                'pendingListingsCount' => $pendingListingsCount,
            ]);
        });
    }
}
