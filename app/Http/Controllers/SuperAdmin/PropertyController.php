<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $ownerId = (string) $request->query('owner_id', 'All');
        $location = (string) $request->query('location', 'All');
        $status = (string) $request->query('status', 'All');
        $listingStatus = (string) $request->query('listing_status', 'All');
        $visibility = (string) $request->query('visibility', 'All');

        $properties = Property::with(['primaryImage', 'owner.ownerProfile'])
            ->when($visibility === 'archived', fn ($query) => $query->archived(), fn ($query) => $query->notArchived())
            ->when($visibility === 'active', fn ($query) => $query->where('is_active', true))
            ->when($visibility === 'deactivated', fn ($query) => $query->where('is_active', false))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('location', 'like', "%{$q}%")
                        ->orWhere('address', 'like', "%{$q}%")
                        ->orWhere('type', 'like', "%{$q}%");
                });
            })
            ->when($ownerId !== 'All' && is_numeric($ownerId), function ($query) use ($ownerId) {
                $query->where('owner_id', (int) $ownerId);
            })
            ->when($location !== 'All' && $location !== '', function ($query) use ($location) {
                $query->where('location', $location);
            })
            ->when($status !== 'All' && in_array($status, ['Available', 'Rented'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($listingStatus !== 'All' && in_array($listingStatus, ['pending', 'approved', 'rejected'], true), function ($query) use ($listingStatus) {
                $query->where('listing_status', $listingStatus);
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $owners = User::with('ownerProfile')
            ->where('role', 'owner')
            ->whereNull('owner_id')
            ->orderBy('name')
            ->get();

        $locations = Property::notArchived()
            ->select('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');

        $counts = [
            'total' => Property::notArchived()->count(),
            'available' => Property::notArchived()->where('status', 'Available')->count(),
            'pendingApproval' => Property::notArchived()->where('listing_status', 'pending')->count(),
            'inactive' => Property::notArchived()->where('is_active', false)->count(),
        ];

        return view('super-admin.properties.index', [
            'activePage' => 'properties',
            'properties' => $properties,
            'owners' => $owners,
            'locations' => $locations,
            'counts' => $counts,
            'filters' => [
                'q' => $q,
                'owner_id' => $ownerId,
                'location' => $location,
                'status' => $status,
                'listing_status' => $listingStatus,
                'visibility' => $visibility,
            ],
        ]);
    }

    public function show(Property $property): View
    {
        $property->load(['images', 'owner.ownerProfile', 'activeTenant', 'listingReviewer']);

        $bookings = $property->bookingRequests()
            ->with('user')
            ->latest()
            ->paginate(8)
            ->withQueryString();

        return view('super-admin.properties.show', [
            'activePage' => 'properties',
            'property' => $property,
            'bookings' => $bookings,
        ]);
    }

    public function approve(Property $property): RedirectResponse
    {
        $property->update([
            'listing_status' => 'approved',
            'is_active' => true,
            'listing_rejection_reason' => null,
            'listing_reviewed_at' => now(),
            'listing_reviewed_by' => Auth::id(),
        ]);

        return back()->with('success', "Listing \"{$property->name}\" approved and published.");
    }

    public function reject(Request $request, Property $property): RedirectResponse
    {
        $data = $request->validate([
            'listing_rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = trim((string) ($data['listing_rejection_reason'] ?? ''));

        $property->update([
            'listing_status' => 'rejected',
            'listing_rejection_reason' => $reason !== '' ? $reason : 'Listing rejected during platform moderation.',
            'listing_reviewed_at' => now(),
            'listing_reviewed_by' => Auth::id(),
        ]);

        return back()->with('success', "Listing \"{$property->name}\" rejected.");
    }

    public function toggleActive(Property $property): RedirectResponse
    {
        $property->update(['is_active' => ! $property->is_active]);

        $msg = $property->is_active
            ? "Listing \"{$property->name}\" activated."
            : "Listing \"{$property->name}\" deactivated and hidden from the User Portal.";

        return back()->with('success', $msg);
    }
}
