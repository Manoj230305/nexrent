<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', 'all');
        $bedrooms = (string) $request->query('bedrooms', 'all');
        $minRent = $request->query('minRent');
        $maxRent = $request->query('maxRent');
        $availableOnly = $request->boolean('available_only', true);
        $sort = (string) $request->query('sort', 'featured');

        // Common User Portal always displays approved, active, non-archived & available properties from all approved owners
        $query = Property::publiclyVisible(true)
            ->with(['primaryImage', 'owner.ownerProfile']);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%")
                    ->orWhere('type', 'like', "%{$q}%")
                    ->orWhere('address', 'like', "%{$q}%");
            });
        }

        if ($type !== 'all' && $type !== '') {
            $query->where('type', $type);
        }

        if ($type === 'Shops') {
            $bedrooms = 'all';
        }

        if ($bedrooms !== 'all' && $bedrooms !== '') {
            if ($bedrooms === '4+') {
                $query->where('bedrooms', '>=', 4);
            } elseif (is_numeric($bedrooms)) {
                $query->where('bedrooms', (int) $bedrooms);
            }
        }

        if (is_numeric($minRent) && (float) $minRent > 0) {
            $query->where('monthly_rent', '>=', (float) $minRent);
        }

        if (is_numeric($maxRent) && (float) $maxRent > 0) {
            $query->where('monthly_rent', '<=', (float) $maxRent);
        }

        if ($sort === 'price-asc') {
            $query->orderBy('monthly_rent');
        } elseif ($sort === 'price-desc') {
            $query->orderByDesc('monthly_rent');
        } else {
            $query->orderByDesc('is_featured')
                ->orderBy('id');
        }

        $properties = $query->paginate(12)->withQueryString();
        $totalCount = Property::publiclyVisible(true)->count();

        return view('user.properties.index', [
            'activePage' => 'properties',
            'properties' => $properties,
            'totalCount' => $totalCount,
            'filters' => [
                'q' => $q,
                'type' => $type,
                'bedrooms' => $bedrooms,
                'minRent' => $minRent,
                'maxRent' => $maxRent,
                'available_only' => $availableOnly,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(Property $property, ?string $slug = null): View|RedirectResponse
    {
        abort_unless($property->isPubliclyVisible(false), 404);

        if ($slug !== null && $slug !== $property->slug) {
            return redirect()->to($property->public_url, 301);
        }

        $property->load(['images', 'owner.ownerProfile']);

        return view('user.properties.show', [
            'activePage' => 'properties',
            'property' => $property,
        ]);
    }
}
