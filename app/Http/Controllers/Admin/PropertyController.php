<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyRequest;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'All');
        $type = (string) $request->query('type', 'All');

        $properties = Property::with(['primaryImage', 'images', 'activeTenant'])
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
            ->get();

        $totalCount = Property::count();

        return view('admin.properties.index', [
            'activePage' => 'properties',
            'properties' => $properties,
            'totalCount' => $totalCount,
            'filters' => [
                'q' => $query,
                'status' => $status,
                'type' => $type,
            ],
            'types' => PropertyRequest::TYPES,
        ]);
    }

    public function create(): View
    {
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
        $data = $request->validated();

        DB::transaction(function () use ($request, $data) {
            $property = Property::create([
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
            ]);

            $this->handlePropertyImages($request, $property, true);
        });

        return redirect()
            ->route('admin.properties.index')
            ->with('success', 'Property added successfully.');
    }

    public function edit(Property $property): View
    {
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
        $data = $request->validated();

        if ($data['status'] === 'Available' && $property->activeTenant()->exists()) {
            return back()
                ->withErrors(['status' => 'Cannot mark this property Available while an active tenant is assigned. End the tenancy first in Tenant Management.'])
                ->withInput();
        }

        DB::transaction(function () use ($request, $property, $data) {
            $property->update([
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
            ]);

            if (! empty($data['delete_images'])) {
                $toDelete = $property->images()->whereIn('id', $data['delete_images'])->get();
                foreach ($toDelete as $img) {
                    $this->deleteStoredFileIfLocal($img->image_path);
                    $img->delete();
                }
            }

            $this->handlePropertyImages($request, $property, false);
        });

        return redirect()
            ->route('admin.properties.index')
            ->with('success', 'Property updated successfully.');
    }

    public function destroy(Property $property): RedirectResponse
    {
        $name = $property->name;

        DB::transaction(function () use ($property) {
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

    private function handlePropertyImages(PropertyRequest $request, Property $property, bool $isCreate): void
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
