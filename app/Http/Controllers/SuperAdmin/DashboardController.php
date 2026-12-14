<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\OwnerProfile;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalOwners = User::where('role', 'owner')->whereNull('owner_id')->count();
        $approvedActiveOwners = OwnerProfile::where('approval_status', 'approved')
            ->where('account_status', 'active')
            ->count();
        $pendingOwners = OwnerProfile::where('approval_status', 'pending')->count();
        $suspendedOwners = OwnerProfile::where('account_status', 'suspended')->count();

        $totalProperties = Property::notArchived()->count();
        $availableProperties = Property::publiclyVisible(true)->count();
        $rentedProperties = Property::notArchived()->where('status', 'Rented')->count();
        $pendingListingsCount = Property::notArchived()->where('listing_status', 'pending')->count();

        $totalCustomers = User::where('role', 'customer')->count();
        $activeCustomers = User::where('role', 'customer')->where('is_active', true)->count();
        $totalBookings = BookingRequest::count();
        $approvedBookings = BookingRequest::where('status', 'Approved')->count();
        $pendingBookings = BookingRequest::where('status', 'Pending')->count();

        $livePct = $totalProperties > 0 ? (int) round(($availableProperties / $totalProperties) * 100) : 0;

        // 6-month Booking Activity series
        $months = collect(range(5, 0))->map(fn (int $ago) => now()->subMonths($ago)->format('Y-m'));
        $bookingSeries = $months->map(function (string $ym) {
            $start = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            return [
                'ym' => $ym,
                'label' => $start->format('M'),
                'fullLabel' => $start->format('F Y'),
                'total' => BookingRequest::whereBetween('created_at', [$start, $end])->count(),
                'approved' => BookingRequest::whereBetween('created_at', [$start, $end])
                    ->where('status', 'Approved')
                    ->count(),
            ];
        })->all();

        $recentPendingOwners = OwnerProfile::with('user')
            ->where('approval_status', 'pending')
            ->latest()
            ->take(4)
            ->get();

        $pendingListings = Property::with(['primaryImage', 'owner.ownerProfile'])
            ->notArchived()
            ->where('listing_status', 'pending')
            ->latest('id')
            ->take(4)
            ->get();

        $recentBookings = BookingRequest::with(['property', 'owner.ownerProfile'])
            ->latest()
            ->take(6)
            ->get();

        $topOwners = User::with('ownerProfile')
            ->where('role', 'owner')
            ->whereNull('owner_id')
            ->withCount([
                'properties as properties_count' => fn ($q) => $q->notArchived(),
                'properties as available_count' => fn ($q) => $q->notArchived()->where('status', 'Available'),
                'properties as rented_count' => fn ($q) => $q->notArchived()->where('status', 'Rented'),
                'tenants as active_tenants_count' => fn ($q) => $q->where('status', 'Active'),
                'ownerBookingRequests',
            ])
            ->orderByDesc('properties_count')
            ->take(5)
            ->get();

        return view('super-admin.dashboard', [
            'activePage' => 'dashboard',
            'stats' => [
                'totalOwners' => $totalOwners,
                'approvedOwners' => $approvedActiveOwners,
                'pendingOwners' => $pendingOwners,
                'suspendedOwners' => $suspendedOwners,
                'totalProperties' => $totalProperties,
                'availableProperties' => $availableProperties,
                'rentedProperties' => $rentedProperties,
                'pendingListings' => $pendingListingsCount,
                'livePct' => $livePct,
                'totalCustomers' => $totalCustomers,
                'activeCustomers' => $activeCustomers,
                'totalBookings' => $totalBookings,
                'approvedBookings' => $approvedBookings,
                'pendingBookings' => $pendingBookings,
                'approvalRatePct' => $totalBookings > 0 ? (int) round(($approvedBookings / $totalBookings) * 100) : 0,
            ],
            'bookingSeries' => $bookingSeries,
            'recentPendingOwners' => $recentPendingOwners,
            'pendingListings' => $pendingListings,
            'recentBookings' => $recentBookings,
            'topOwners' => $topOwners,
        ]);
    }
}
