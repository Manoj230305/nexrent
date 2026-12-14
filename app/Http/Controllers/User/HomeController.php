<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featuredProperties = Property::publiclyVisible(true)
            ->with(['primaryImage', 'owner.ownerProfile'])
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->take(3)
            ->get();

        $totalProperties = Property::publiclyVisible(true)->count();

        return view('user.home', [
            'activePage' => 'home',
            'featuredProperties' => $featuredProperties,
            'totalProperties' => $totalProperties,
        ]);
    }
}
