<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'All');

        $customers = User::where('role', 'customer')
            ->withCount('bookingRequests')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'total' => User::where('role', 'customer')->count(),
            'active' => User::where('role', 'customer')->where('is_active', true)->count(),
            'inactive' => User::where('role', 'customer')->where('is_active', false)->count(),
            'bookings' => BookingRequest::count(),
        ];

        return view('super-admin.customers.index', [
            'activePage' => 'customers',
            'customers' => $customers,
            'counts' => $counts,
            'filters' => [
                'q' => $q,
                'status' => $status,
            ],
        ]);
    }

    public function show(User $customer): View
    {
        abort_unless($customer->isCustomer(), 404);

        $bookings = $customer->bookingRequests()
            ->with(['property', 'owner.ownerProfile'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('super-admin.customers.show', [
            'activePage' => 'customers',
            'customer' => $customer,
            'bookings' => $bookings,
        ]);
    }

    public function toggleStatus(User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $customer->update(['is_active' => ! $customer->is_active]);

        $msg = $customer->is_active
            ? "Customer {$customer->name} reactivated."
            : "Customer {$customer->name} deactivated.";

        return back()->with('success', $msg);
    }
}
