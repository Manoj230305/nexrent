<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TenantRequest;
use App\Models\BookingRequest;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenancy;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $ownerId = Auth::user()->ownerAccountId();
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'All');

        $tenants = Tenant::forOwner($ownerId)
            ->with(['property', 'tenancies.property'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhereHas('property', function ($pq) use ($q) {
                            $pq->where('name', 'like', "%{$q}%")
                                ->orWhere('location', 'like', "%{$q}%");
                        });
                });
            })
            ->when($status !== 'All' && in_array($status, ['Active', 'Vacated'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderByRaw("CASE WHEN status = 'Active' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totalCount = Tenant::forOwner($ownerId)->count();

        return view('admin.tenants.index', [
            'activePage' => 'tenants',
            'tenants' => $tenants,
            'totalCount' => $totalCount,
            'filters' => [
                'q' => $q,
                'status' => $status,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Tenant::class);

        $ownerId = Auth::user()->ownerAccountId();
        $availableProperties = Property::forOwner($ownerId)
            ->notArchived()
            ->where('status', 'Available')
            ->orderBy('name')
            ->get();

        $booking = null;
        if ($request->filled('booking_id')) {
            $booking = BookingRequest::forOwner($ownerId)
                ->with('property')
                ->find($request->query('booking_id'));
        }

        return view('admin.tenants.form', [
            'activePage' => 'tenants',
            'tenant' => null,
            'eligibleProperties' => $availableProperties,
            'prefillBooking' => $booking,
        ]);
    }

    public function store(TenantRequest $request): RedirectResponse
    {
        $this->authorize('create', Tenant::class);

        $ownerId = Auth::user()->ownerAccountId();
        $data = $request->validated();

        $error = DB::transaction(function () use ($data, $ownerId) {
            $property = Property::forOwner($ownerId)
                ->notArchived()
                ->lockForUpdate()
                ->findOrFail($data['property_id']);

            $hasActiveTenant = Tenant::where('property_id', $property->id)
                ->where('status', 'Active')
                ->exists()
                || Tenancy::where('property_id', $property->id)
                    ->where('status', 'Active')
                    ->exists();

            if (! $property->isAvailable() || $hasActiveTenant) {
                return 'This property already has an active tenant or is not Available.';
            }

            $bookingId = null;
            if (! empty($data['booking_request_id'])) {
                $booking = BookingRequest::forOwner($ownerId)->find($data['booking_request_id']);
                $bookingId = $booking?->id;
            }

            $tenant = Tenant::create([
                'owner_id' => $ownerId,
                'property_id' => $property->id,
                'booking_request_id' => $bookingId,
                'name' => trim($data['name']),
                'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
                'mobile' => ! empty($data['mobile']) ? preg_replace('/\s+/', '', $data['mobile']) : null,
                'address' => ! empty($data['address']) ? trim($data['address']) : null,
                'monthly_rent' => $data['monthly_rent'],
                'security_deposit' => $data['security_deposit'],
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'status' => 'Active',
            ]);

            $tenancy = Tenancy::create([
                'owner_id' => $ownerId,
                'property_id' => $property->id,
                'tenant_id' => $tenant->id,
                'booking_request_id' => $bookingId,
                'monthly_rent' => $tenant->monthly_rent,
                'security_deposit' => $tenant->security_deposit,
                'start_date' => $tenant->start_date,
                'duration' => $tenant->duration,
                'end_date' => $tenant->end_date,
                'status' => 'Active',
            ]);

            $property->update(['status' => 'Rented']);

            $cycle = now()->format('Y-m');
            $dueDate = now()->startOfMonth()->addDays(4);
            RentRecord::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'billing_cycle' => $cycle,
                ],
                [
                    'owner_id' => $ownerId,
                    'tenancy_id' => $tenancy->id,
                    'property_id' => $property->id,
                    'due_date' => $dueDate->toDateString(),
                    'amount_due' => $tenant->monthly_rent,
                    'status' => $dueDate->lt(now()->startOfDay()) ? 'Overdue' : 'Pending',
                ]
            );

            return null;
        });

        if ($error) {
            return back()->withErrors(['property_id' => $error])->withInput();
        }

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', 'Tenant added and property marked Rented.');
    }

    public function edit(Tenant $tenant): View
    {
        $this->authorize('update', $tenant);

        $ownerId = Auth::user()->ownerAccountId();
        $eligibleProperties = Property::forOwner($ownerId)
            ->notArchived()
            ->where(function ($q) use ($tenant) {
                $q->where('status', 'Available');
                if ($tenant->property_id) {
                    $q->orWhere('id', $tenant->property_id);
                }
            })
            ->orderBy('name')
            ->get();

        return view('admin.tenants.form', [
            'activePage' => 'tenants',
            'tenant' => $tenant,
            'eligibleProperties' => $eligibleProperties,
            'prefillBooking' => null,
        ]);
    }

    public function update(TenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $ownerId = Auth::user()->ownerAccountId();
        $data = $request->validated();

        $error = DB::transaction(function () use ($data, $tenant, $ownerId) {
            $newPropertyId = ! empty($data['property_id']) ? (int) $data['property_id'] : null;

            if ($tenant->status === 'Active' && $newPropertyId && $newPropertyId !== $tenant->property_id) {
                $newProp = Property::forOwner($ownerId)->notArchived()->lockForUpdate()->findOrFail($newPropertyId);
                $hasActiveTenant = Tenant::where('property_id', $newProp->id)
                    ->where('status', 'Active')
                    ->where('id', '!=', $tenant->id)
                    ->exists()
                    || Tenancy::where('property_id', $newProp->id)
                        ->where('status', 'Active')
                        ->where('tenant_id', '!=', $tenant->id)
                        ->exists();

                if (! $newProp->isAvailable() || $hasActiveTenant) {
                    return 'Only Available properties without an active tenant can be assigned.';
                }

                if ($tenant->property_id) {
                    Property::forOwner($ownerId)->whereKey($tenant->property_id)->update(['status' => 'Available']);
                }

                $newProp->update(['status' => 'Rented']);
            }

            $assignedPropId = $tenant->status === 'Active' ? $newPropertyId : $tenant->property_id;

            $tenant->update([
                'property_id' => $assignedPropId,
                'name' => trim($data['name']),
                'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
                'mobile' => ! empty($data['mobile']) ? preg_replace('/\s+/', '', $data['mobile']) : null,
                'address' => ! empty($data['address']) ? trim($data['address']) : null,
                'monthly_rent' => $data['monthly_rent'],
                'security_deposit' => $data['security_deposit'],
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
            ]);

            if ($tenant->status === 'Active') {
                $activeTenancy = $tenant->activeTenancy;
                if ($activeTenancy && $assignedPropId && $activeTenancy->property_id !== $assignedPropId) {
                    $activeTenancy->update([
                        'status' => 'Vacated',
                        'end_date' => now()->toDateString(),
                    ]);
                    Tenancy::create([
                        'owner_id' => $ownerId,
                        'property_id' => $assignedPropId,
                        'tenant_id' => $tenant->id,
                        'monthly_rent' => $tenant->monthly_rent,
                        'security_deposit' => $tenant->security_deposit,
                        'start_date' => $tenant->start_date,
                        'end_date' => $tenant->end_date,
                        'status' => 'Active',
                    ]);
                } elseif ($activeTenancy) {
                    $activeTenancy->update([
                        'monthly_rent' => $tenant->monthly_rent,
                        'security_deposit' => $tenant->security_deposit,
                        'start_date' => $tenant->start_date,
                        'end_date' => $tenant->end_date,
                    ]);
                }
            }

            return null;
        });

        if ($error) {
            return back()->withErrors(['property_id' => $error])->withInput();
        }

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', 'Tenant updated successfully.');
    }

    public function endTenancy(Tenant $tenant): RedirectResponse
    {
        $this->authorize('endTenancy', $tenant);

        if ($tenant->status === 'Vacated') {
            return back()->with('error', 'This tenancy has already ended.');
        }

        $ownerId = Auth::user()->ownerAccountId();

        DB::transaction(function () use ($tenant, $ownerId) {
            $propertyId = $tenant->property_id;
            $endDate = $tenant->end_date ?? now()->toDateString();

            $tenant->update([
                'status' => 'Vacated',
                'end_date' => $endDate,
            ]);

            $tenant->tenancies()->where('status', 'Active')->update([
                'status' => 'Vacated',
                'end_date' => $endDate,
            ]);

            if ($propertyId) {
                Property::forOwner($ownerId)->whereKey($propertyId)->update(['status' => 'Available']);
            }
        });

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "Tenancy ended for {$tenant->name}. Property is now Available.");
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $this->authorize('delete', $tenant);

        $ownerId = Auth::user()->ownerAccountId();
        $name = $tenant->name;

        DB::transaction(function () use ($tenant, $ownerId) {
            if ($tenant->status === 'Active' && $tenant->property_id) {
                Property::forOwner($ownerId)->whereKey($tenant->property_id)->update(['status' => 'Available']);
            }

            $tenant->delete();
        });

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "{$name} removed.");
    }
}
