<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BookingRequestController extends Controller
{
    public function index(Request $request): View
    {
        $ownerId = Auth::user()->ownerAccountId();
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'All');

        $bookings = BookingRequest::forOwner($ownerId)
            ->with(['property', 'user', 'tenant', 'tenancy'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('reference_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhereHas('property', function ($pq) use ($q) {
                            $pq->where('name', 'like', "%{$q}%")
                                ->orWhere('location', 'like', "%{$q}%");
                        });
                });
            })
            ->when($status !== 'All' && in_array($status, ['Pending', 'Approved', 'Rejected'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'total' => BookingRequest::forOwner($ownerId)->count(),
            'pending' => BookingRequest::forOwner($ownerId)->where('status', 'Pending')->count(),
            'approved' => BookingRequest::forOwner($ownerId)->where('status', 'Approved')->count(),
            'rejected' => BookingRequest::forOwner($ownerId)->where('status', 'Rejected')->count(),
        ];

        return view('admin.bookings.index', [
            'activePage' => 'bookings',
            'bookings' => $bookings,
            'counts' => $counts,
            'filters' => [
                'q' => $q,
                'status' => $status,
            ],
        ]);
    }

    public function approve(Request $request, BookingRequest $bookingRequest): RedirectResponse
    {
        $this->authorize('approve', $bookingRequest);

        if ($bookingRequest->status !== 'Pending') {
            return back()->with('error', 'Only pending booking requests can be updated.');
        }

        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $bookingRequest->update([
            'status' => 'Approved',
            'admin_notes' => $validated['admin_notes'] ?? $bookingRequest->admin_notes,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Booking request {$bookingRequest->reference_no} approved.");
    }

    public function reject(Request $request, BookingRequest $bookingRequest): RedirectResponse
    {
        $this->authorize('reject', $bookingRequest);

        if ($bookingRequest->status !== 'Pending') {
            return back()->with('error', 'Only pending booking requests can be updated.');
        }

        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $bookingRequest->update([
            'status' => 'Rejected',
            'admin_notes' => $validated['admin_notes'] ?? $bookingRequest->admin_notes,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Booking request {$bookingRequest->reference_no} rejected.");
    }
}
