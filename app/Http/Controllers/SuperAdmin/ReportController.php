<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\OwnerProfile;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $ownerStats = [
            'total' => User::where('role', 'owner')->whereNull('owner_id')->count(),
            'approved' => OwnerProfile::where('approval_status', 'approved')->where('account_status', 'active')->count(),
            'pending' => OwnerProfile::where('approval_status', 'pending')->count(),
            'rejected' => OwnerProfile::where('approval_status', 'rejected')->count(),
            'suspended' => OwnerProfile::where('account_status', 'suspended')->count(),
        ];

        $totalProps = Property::notArchived()->count();
        $availableProps = Property::notArchived()->where('status', 'Available')->count();
        $rentedProps = Property::notArchived()->where('status', 'Rented')->count();
        $pendingListings = Property::notArchived()->where('listing_status', 'pending')->count();
        $occupancyPct = $totalProps > 0 ? (int) round(($rentedProps / $totalProps) * 100) : 0;

        $propertyStats = [
            'total' => $totalProps,
            'available' => $availableProps,
            'rented' => $rentedProps,
            'pendingListing' => $pendingListings,
            'archived' => Property::archived()->count(),
            'occupancyPct' => $occupancyPct,
        ];

        $totalBookings = BookingRequest::count();
        $approvedBookings = BookingRequest::where('status', 'Approved')->count();
        $pendingBookings = BookingRequest::where('status', 'Pending')->count();
        $rejectedBookings = BookingRequest::where('status', 'Rejected')->count();

        $bookingStats = [
            'total' => $totalBookings,
            'pending' => $pendingBookings,
            'approved' => $approvedBookings,
            'rejected' => $rejectedBookings,
            'approvalPct' => $totalBookings > 0 ? (int) round(($approvedBookings / $totalBookings) * 100) : 0,
        ];

        $customerStats = [
            'total' => User::where('role', 'customer')->count(),
            'active' => User::where('role', 'customer')->where('is_active', true)->count(),
        ];

        $byType = Property::notArchived()
            ->select('type', DB::raw('COUNT(*) as total'))
            ->groupBy('type')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) use ($totalProps) {
                $row->pct = $totalProps > 0 ? (int) round(($row->total / $totalProps) * 100) : 0;

                return $row;
            });

        $byLocation = Property::notArchived()
            ->select('location', DB::raw('COUNT(*) as total'))
            ->groupBy('location')
            ->orderByDesc('total')
            ->take(5)
            ->get()
            ->map(function ($row) use ($totalProps) {
                $row->pct = $totalProps > 0 ? (int) round(($row->total / $totalProps) * 100) : 0;

                return $row;
            });

        // Last 6 months Booking Activity Trend
        $months = collect(range(5, 0))->map(fn (int $ago) => now()->subMonths($ago)->format('Y-m'));
        $bookingSeries = $months->map(function (string $ym) {
            $start = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            $total = BookingRequest::whereBetween('created_at', [$start, $end])->count();
            $approved = BookingRequest::whereBetween('created_at', [$start, $end])
                ->where('status', 'Approved')
                ->count();

            return [
                'ym' => $ym,
                'label' => $start->format('M'),
                'fullLabel' => $start->format('F Y'),
                'total' => $total,
                'approved' => $approved,
            ];
        })->all();

        $ownerBreakdown = User::with('ownerProfile')
            ->where('role', 'owner')
            ->whereNull('owner_id')
            ->withCount([
                'properties as total_properties' => fn ($q) => $q->notArchived(),
                'properties as available_properties' => fn ($q) => $q->notArchived()->where('status', 'Available'),
                'properties as rented_properties' => fn ($q) => $q->notArchived()->where('status', 'Rented'),
                'tenants as active_tenants' => fn ($q) => $q->where('status', 'Active'),
                'ownerBookingRequests as total_bookings',
                'ownerBookingRequests as pending_bookings' => fn ($q) => $q->where('status', 'Pending'),
            ])
            ->orderByDesc('total_properties')
            ->paginate(10)
            ->withQueryString();

        return view('super-admin.reports.index', [
            'activePage' => 'reports',
            'ownerStats' => $ownerStats,
            'propertyStats' => $propertyStats,
            'bookingStats' => $bookingStats,
            'customerStats' => $customerStats,
            'byType' => $byType,
            'byLocation' => $byLocation,
            'bookingSeries' => $bookingSeries,
            'ownerBreakdown' => $ownerBreakdown,
        ]);
    }
}
