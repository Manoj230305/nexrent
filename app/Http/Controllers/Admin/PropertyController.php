<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyRequest;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $ownerId = Auth::user()->ownerAccountId();
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'All');
        $type = (string) $request->query('type', 'All');
        $viewMode = (string) $request->query('archived', 'active');

        $properties = Property::forOwner($ownerId)
            ->with(['primaryImage', 'images', 'activeTenant'])
            ->when($viewMode === 'archived', fn ($q) => $q->archived(), fn ($q) => $q->notArchived())
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('name', 'like', "%{$query}%")
                        ->orWhere('location', 'like', "%{$query}%")
                        ->orWhere('address', 'like', "%{$query}%")
                        ->orWhere('type', 'like', "%{$query}%");
                });
            })
            ->when($status !== 'All' && in_array($status, ['Available', 'Rented'], true), function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($type !== 'All' && in_array($type, PropertyRequest::TYPES, true), function ($q) use ($type) {
                $q->where('type', $type);
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $totalCount = Property::forOwner($ownerId)->notArchived()->count();
        $archivedCount = Property::forOwner($ownerId)->archived()->count();

        return view('admin.properties.index', [
            'activePage' => 'properties',
            'properties' => $properties,
            'totalCount' => $totalCount,
            'archivedCount' => $archivedCount,
            'filters' => [
                'q' => $query,
                'status' => $status,
                'type' => $type,
                'archived' => $viewMode,
            ],
            'types' => PropertyRequest::TYPES,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Property::class);

        return view('admin.properties.form', [
            'activePage' => 'properties',
            'property' => null,
            'types' => PropertyRequest::TYPES,
            'amenityOptions' => PropertyRequest::AMENITIES,
            'presetImages' => PropertyRequest::PRESET_IMAGES,
        ]);
    }

    public function store(PropertyRequest $request): RedirectResponse
    {
        $this->authorize('create', Property::class);

        $data = $request->validated();
        $ownerId = Auth::user()->ownerAccountId();
        $requireListingApproval = PlatformSetting::requireListingApproval();

        DB::transaction(function () use ($request, $data, $ownerId, $requireListingApproval) {
            $property = Property::create([
                'owner_id' => $ownerId,
                'name' => $data['name'],
                'type' => $data['type'],
                'location' => $data['location'],
                'address' => $data['address'],
                'bedrooms' => $data['bedrooms'],
                'bathrooms' => $data['bathrooms'],
                'area_sqft' => $data['area_sqft'] ?? null,
                'furnishing' => $data['furnishing'] ?? null,
                'monthly_rent' => $data['monthly_rent'],
                'security_deposit' => $data['security_deposit'],
                'status' => $data['status'],
                'is_featured' => $request->boolean('is_featured'),
                'listing_status' => $requireListingApproval ? 'pending' : 'approved',
                'is_active' => true,
                'description' => $data['description'],
                'amenities' => $data['amenities'] ?? [],
            ]);

            $this->handlePropertyImages($request, $property);
        });

        $msg = $requireListingApproval
            ? 'Property added and submitted for platform listing approval.'
            : 'Property added successfully.';

        return redirect()
            ->route('admin.properties.index')
            ->with('success', $msg);
    }

    public function edit(Property $property): View
    {
        $this->authorize('update', $property);

        $property->load(['images', 'activeTenant']);

        return view('admin.properties.form', [
            'activePage' => 'properties',
            'property' => $property,
            'types' => PropertyRequest::TYPES,
            'amenityOptions' => PropertyRequest::AMENITIES,
            'presetImages' => PropertyRequest::PRESET_IMAGES,
        ]);
    }

    public function update(PropertyRequest $request, Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $data = $request->validated();

        if ($data['status'] === 'Available' && ($property->activeTenant()->exists() || $property->activeTenancy()->exists())) {
            return back()
                ->withErrors(['status' => 'Cannot mark this property Available while an active tenant is assigned. End the tenancy first in Tenant Management.'])
                ->withInput();
        }

        DB::transaction(function () use ($request, $property, $data) {
            $wasRejected = $property->listing_status === 'rejected';

            $updatePayload = [
                'name' => $data['name'],
                'type' => $data['type'],
                'location' => $data['location'],
                'address' => $data['address'],
                'bedrooms' => $data['bedrooms'],
                'bathrooms' => $data['bathrooms'],
                'area_sqft' => $data['area_sqft'] ?? null,
                'furnishing' => $data['furnishing'] ?? null,
                'monthly_rent' => $data['monthly_rent'],
                'security_deposit' => $data['security_deposit'],
                'status' => $data['status'],
                'is_featured' => $request->boolean('is_featured'),
                'description' => $data['description'],
                'amenities' => $data['amenities'] ?? [],
            ];

            if ($wasRejected) {
                $updatePayload['listing_status'] = PlatformSetting::requireListingApproval() ? 'pending' : 'approved';
                $updatePayload['listing_rejection_reason'] = null;
                $updatePayload['listing_reviewed_at'] = null;
                $updatePayload['listing_reviewed_by'] = null;
            }

            $property->update($updatePayload);

            if (! empty($data['delete_images'])) {
                $toDelete = $property->images()->whereIn('id', $data['delete_images'])->get();
                foreach ($toDelete as $img) {
                    $this->deleteStoredFileIfLocal($img->image_path);
                    $img->delete();
                }
            }

            $this->handlePropertyImages($request, $property);
        });

        return redirect()
            ->route('admin.properties.index')
            ->with('success', 'Property updated successfully.');
    }

    public function archive(Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        if ($property->activeTenant()->exists() || $property->activeTenancy()->exists()) {
            return back()->with('error', 'End the active tenancy before archiving this property.');
        }

        $property->update([
            'archived_at' => now(),
            'is_featured' => false,
        ]);

        return redirect()
            ->route('admin.properties.index')
            ->with('success', "\"{$property->name}\" archived.");
    }

    public function restore(Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $property->update(['archived_at' => null]);

        return redirect()
            ->route('admin.properties.index')
            ->with('success', "\"{$property->name}\" restored to active portfolio.");
    }

    public function destroy(Property $property): RedirectResponse
    {
        $this->authorize('delete', $property);

        $name = $property->name;

        DB::transaction(function () use ($property) {
            $property->tenancies()->where('status', 'Active')->update([
                'status' => 'Vacated',
                'end_date' => now()->toDateString(),
                'property_id' => null,
            ]);
            $property->tenancies()->update(['property_id' => null]);

            $property->tenants()->where('status', 'Active')->update([
                'status' => 'Vacated',
                'property_id' => null,
            ]);
            $property->tenants()->update(['property_id' => null]);

            foreach ($property->images as $img) {
                $this->deleteStoredFileIfLocal($img->image_path);
            }

            $property->delete();
        });

        return redirect()
            ->route('admin.properties.index')
            ->with('success', "\"{$name}\" deleted.");
    }

    private function handlePropertyImages(PropertyRequest $request, Property $property): void
    {
        $nextOrder = (int) ($property->images()->max('sort_order') ?? -1) + 1;

        if ($request->hasFile('images')) {
            $property->images()->update(['is_primary' => false]);

            foreach ($request->file('images') as $idx => $file) {
                $path = $file->store('properties', 'public');
                PropertyImage::create([
                    'property_id' => $property->id,
                    'image_path' => $path,
                    'is_primary' => $idx === 0,
                    'sort_order' => $nextOrder++,
                ]);
            }

            return;
        }

        $preset = $request->input('preset_image');
        if ($preset) {
            $property->images()->update(['is_primary' => false]);

            $existingPreset = $property->images()->where('image_path', $preset)->first();
            if ($existingPreset) {
                $existingPreset->update(['is_primary' => true]);
            } else {
                PropertyImage::create([
                    'property_id' => $property->id,
                    'image_path' => $preset,
                    'is_primary' => true,
                    'sort_order' => $nextOrder,
                ]);
            }

            return;
        }

        if (! $property->images()->exists()) {
            PropertyImage::create([
                'property_id' => $property->id,
                'image_path' => PropertyRequest::PRESET_IMAGES[0]['path'],
                'is_primary' => true,
                'sort_order' => 0,
            ]);
        } elseif (! $property->images()->where('is_primary', true)->exists()) {
            $first = $property->images()->orderBy('sort_order')->first();
            if ($first) {
                $first->update(['is_primary' => true]);
            }
        }
    }

    private function deleteStoredFileIfLocal(string $path): void
    {
        if (str_starts_with($path, 'properties/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
