<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'All');
        $ownerId = (string) $request->query('owner_id', 'All');

        $bookings = BookingRequest::with(['property', 'owner.ownerProfile', 'user'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('reference_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhereHas('property', fn ($pq) => $pq->where('name', 'like', "%{$q}%")->orWhere('location', 'like', "%{$q}%"));
                });
            })
            ->when($status !== 'All' && in_array($status, ['Pending', 'Approved', 'Rejected'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($ownerId !== 'All' && is_numeric($ownerId), function ($query) use ($ownerId) {
                $query->where('owner_id', (int) $ownerId);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $owners = User::with('ownerProfile')
            ->where('role', 'owner')
            ->whereNull('owner_id')
            ->orderBy('name')
            ->get();

        $counts = [
            'total' => BookingRequest::count(),
            'pending' => BookingRequest::where('status', 'Pending')->count(),
            'approved' => BookingRequest::where('status', 'Approved')->count(),
            'rejected' => BookingRequest::where('status', 'Rejected')->count(),
        ];

        return view('super-admin.bookings.index', [
            'activePage' => 'bookings',
            'bookings' => $bookings,
            'owners' => $owners,
            'counts' => $counts,
            'filters' => [
                'q' => $q,
                'status' => $status,
                'owner_id' => $ownerId,
            ],
        ]);
    }
}
