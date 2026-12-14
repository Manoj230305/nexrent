<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\OwnerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $approval = (string) $request->query('approval', 'All');
        $status = (string) $request->query('status', 'All');

        $owners = User::with('ownerProfile')
            ->where('role', 'owner')
            ->whereNull('owner_id')
            ->withCount([
                'properties' => fn ($pq) => $pq->notArchived(),
                'tenants as active_tenants_count' => fn ($tq) => $tq->where('status', 'Active'),
                'ownerBookingRequests',
            ])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhereHas('ownerProfile', function ($pq) use ($q) {
                            $pq->where('business_name', 'like', "%{$q}%")
                                ->orWhere('city', 'like', "%{$q}%");
                        });
                });
            })
            ->when($approval !== 'All' && in_array($approval, ['pending', 'approved', 'rejected'], true), function ($query) use ($approval) {
                $query->whereHas('ownerProfile', fn ($pq) => $pq->where('approval_status', $approval));
            })
            ->when($status !== 'All' && in_array($status, ['active', 'suspended'], true), function ($query) use ($status) {
                $query->whereHas('ownerProfile', fn ($pq) => $pq->where('account_status', $status));
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'total' => User::where('role', 'owner')->whereNull('owner_id')->count(),
            'pending' => OwnerProfile::where('approval_status', 'pending')->count(),
            'approved' => OwnerProfile::where('approval_status', 'approved')->count(),
            'suspended' => OwnerProfile::where('account_status', 'suspended')->count(),
        ];

        return view('super-admin.owners.index', [
            'activePage' => 'owners',
            'owners' => $owners,
            'counts' => $counts,
            'filters' => [
                'q' => $q,
                'approval' => $approval,
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        return view('super-admin.owners.form', [
            'activePage' => 'owners',
            'owner' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'business_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'mobile' => ['required', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
            'public_email' => ['nullable', 'email', 'max:255'],
            'city' => ['required', 'string', 'min:2', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'approval_status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'account_status' => ['required', Rule::in(['active', 'suspended'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
        ]);

        $owner = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'mobile' => preg_replace('/\s+/', '', $data['mobile']),
                'role' => 'owner',
                'is_active' => $data['account_status'] === 'active',
                'password' => $data['password'],
            ]);

            OwnerProfile::create([
                'user_id' => $user->id,
                'business_name' => trim($data['business_name']),
                'owner_name' => trim($data['name']),
                'contact_number' => preg_replace('/\s+/', '', $data['mobile']),
                'public_email' => ! empty($data['public_email']) ? strtolower(trim($data['public_email'])) : null,
                'city' => trim($data['city']),
                'address' => ! empty($data['address']) ? trim($data['address']) : null,
                'approval_status' => $data['approval_status'],
                'account_status' => $data['account_status'],
                'approved_at' => $data['approval_status'] === 'approved' ? now() : null,
                'approved_by' => $data['approval_status'] === 'approved' ? Auth::id() : null,
            ]);

            return $user;
        });

        return redirect()
            ->route('super-admin.owners.show', $owner)
            ->with('success', "Owner account created for {$owner->name}.");
    }

    public function show(User $owner): View
    {
        abort_unless($owner->isOwner() && $owner->owner_id === null, 404);

        $owner->load('ownerProfile');

        $properties = $owner->properties()
            ->with('primaryImage')
            ->notArchived()
            ->latest('id')
            ->paginate(10, ['*'], 'props_page')
            ->withQueryString();

        $recentBookings = $owner->ownerBookingRequests()
            ->with('property')
            ->latest()
            ->paginate(10, ['*'], 'bookings_page')
            ->withQueryString();

        $metrics = [
            'propertiesCount' => $owner->properties()->notArchived()->count(),
            'availableCount' => $owner->properties()->notArchived()->where('status', 'Available')->count(),
            'activeTenantsCount' => $owner->tenants()->where('status', 'Active')->count(),
            'bookingsCount' => $owner->ownerBookingRequests()->count(),
            'pendingBookingsCount' => $owner->ownerBookingRequests()->where('status', 'Pending')->count(),
        ];

        return view('super-admin.owners.show', [
            'activePage' => 'owners',
            'owner' => $owner,
            'profile' => $owner->ownerProfile,
            'properties' => $properties,
            'recentBookings' => $recentBookings,
            'metrics' => $metrics,
        ]);
    }

    public function edit(User $owner): View
    {
        abort_unless($owner->isOwner() && $owner->owner_id === null, 404);
        $owner->load('ownerProfile');

        return view('super-admin.owners.form', [
            'activePage' => 'owners',
            'owner' => $owner,
        ]);
    }

    public function update(Request $request, User $owner): RedirectResponse
    {
        abort_unless($owner->isOwner() && $owner->owner_id === null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'business_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($owner->id)],
            'mobile' => ['required', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
            'public_email' => ['nullable', 'email', 'max:255'],
            'city' => ['required', 'string', 'min:2', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'approval_status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'account_status' => ['required', Rule::in(['active', 'suspended'])],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($owner, $data) {
            $userData = [
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'mobile' => preg_replace('/\s+/', '', $data['mobile']),
                'is_active' => $data['account_status'] === 'active',
            ];
            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }
            $owner->update($userData);

            $profile = $owner->ownerProfile()->firstOrNew(['user_id' => $owner->id]);
            $profile->fill([
                'business_name' => trim($data['business_name']),
                'owner_name' => trim($data['name']),
                'contact_number' => preg_replace('/\s+/', '', $data['mobile']),
                'public_email' => ! empty($data['public_email']) ? strtolower(trim($data['public_email'])) : null,
                'city' => trim($data['city']),
                'address' => ! empty($data['address']) ? trim($data['address']) : null,
                'approval_status' => $data['approval_status'],
                'account_status' => $data['account_status'],
            ]);

            if ($data['approval_status'] === 'approved' && ! $profile->approved_at) {
                $profile->approved_at = now();
                $profile->approved_by = Auth::id();
                $profile->rejection_reason = null;
            }
            $profile->save();
        });

        return redirect()
            ->route('super-admin.owners.show', $owner)
            ->with('success', "Owner profile updated for {$owner->name}.");
    }

    public function approve(User $owner): RedirectResponse
    {
        abort_unless($owner->isOwner() && $owner->owner_id === null, 404);

        DB::transaction(function () use ($owner) {
            $owner->update(['is_active' => true]);

            OwnerProfile::updateOrCreate(
                ['user_id' => $owner->id],
                [
                    'business_name' => $owner->ownerProfile?->business_name ?: $owner->name . ' Rentals',
                    'owner_name' => $owner->ownerProfile?->owner_name ?: $owner->name,
                    'contact_number' => $owner->ownerProfile?->contact_number ?: ($owner->mobile ?: ''),
                    'approval_status' => 'approved',
                    'account_status' => 'active',
                    'rejection_reason' => null,
                    'approved_at' => now(),
                    'approved_by' => Auth::id(),
                ]
            );
        });

        return back()->with('success', "{$owner->name} has been approved and can now manage properties.");
    }

    public function reject(Request $request, User $owner): RedirectResponse
    {
        abort_unless($owner->isOwner() && $owner->owner_id === null, 404);

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = trim((string) ($validated['rejection_reason'] ?? ''));

        OwnerProfile::updateOrCreate(
            ['user_id' => $owner->id],
            [
                'business_name' => $owner->ownerProfile?->business_name ?: $owner->name . ' Rentals',
                'owner_name' => $owner->ownerProfile?->owner_name ?: $owner->name,
                'contact_number' => $owner->ownerProfile?->contact_number ?: ($owner->mobile ?: ''),
                'approval_status' => 'rejected',
                'rejection_reason' => $reason !== '' ? $reason : 'Registration declined by platform administrator.',
            ]
        );

        return back()->with('success', "Registration for {$owner->name} marked as rejected.");
    }

    public function toggleStatus(User $owner): RedirectResponse
    {
        abort_unless($owner->isOwner() && $owner->owner_id === null, 404);

        $profile = $owner->ownerProfile;
        $currentlyActive = ($profile?->account_status ?? 'active') === 'active' && $owner->is_active;
        $newStatus = $currentlyActive ? 'suspended' : 'active';

        DB::transaction(function () use ($owner, $newStatus) {
            $owner->update(['is_active' => $newStatus === 'active']);
            $owner->ownerProfile()->updateOrCreate(
                ['user_id' => $owner->id],
                [
                    'business_name' => $owner->ownerProfile?->business_name ?: $owner->name . ' Rentals',
                    'owner_name' => $owner->ownerProfile?->owner_name ?: $owner->name,
                    'contact_number' => $owner->ownerProfile?->contact_number ?: ($owner->mobile ?: ''),
                    'account_status' => $newStatus,
                ]
            );
        });

        $msg = $newStatus === 'active'
            ? "{$owner->name} account reactivated."
            : "{$owner->name} account suspended. Their listings are now hidden from the User Portal.";

        return back()->with('success', $msg);
    }
}
