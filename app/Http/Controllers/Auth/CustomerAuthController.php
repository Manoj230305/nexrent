<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        $propertyId = $this->resolvePendingPropertyId($request);

        if (Auth::check() && Auth::user()->isCustomer()) {
            if ($propertyId) {
                return redirect()->route('booking.create', ['property' => $propertyId]);
            }

            return redirect()->route('properties.index');
        }

        $pendingProperty = $propertyId ? Property::publiclyVisible()->with('primaryImage')->find($propertyId) : null;

        return view('user.auth.login', [
            'pendingProperty' => $pendingProperty,
            'propertyId' => $propertyId,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $propertyId = $this->resolvePendingPropertyId($request);

        if (! Auth::attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'role' => 'customer',
            'is_active' => true,
        ])) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->withInput($request->only('email', 'property_id'));
        }

        $request->session()->regenerate();

        if ($propertyId) {
            $request->session()->forget('pending_property_id');

            return redirect()
                ->route('booking.create', ['property' => $propertyId])
                ->with('success', 'Welcome back! Complete your booking request below.');
        }

        return redirect()
            ->intended(route('properties.index'))
            ->with('success', 'Logged in successfully.');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        $propertyId = $this->resolvePendingPropertyId($request);

        if (Auth::check() && Auth::user()->isCustomer()) {
            if ($propertyId) {
                return redirect()->route('booking.create', ['property' => $propertyId]);
            }

            return redirect()->route('properties.index');
        }

        $pendingProperty = $propertyId ? Property::publiclyVisible()->with('primaryImage')->find($propertyId) : null;

        return view('user.auth.register', [
            'pendingProperty' => $pendingProperty,
            'propertyId' => $propertyId,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'mobile' => ['required', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'mobile.regex' => 'Please enter a valid 10-digit mobile number.',
        ]);

        $propertyId = $this->resolvePendingPropertyId($request);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'mobile' => preg_replace('/\s+/', '', $validated['mobile']),
            'role' => 'customer',
            'is_active' => true,
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if ($propertyId) {
            $request->session()->forget('pending_property_id');

            return redirect()
                ->route('booking.create', ['property' => $propertyId])
                ->with('success', 'Account created! You can now submit your booking request.');
        }

        return redirect()
            ->route('properties.index')
            ->with('success', 'Registration successful! Welcome to NexRent.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out.');
    }

    private function resolvePendingPropertyId(Request $request): ?int
    {
        $fromRequest = $request->input('property_id', $request->query('propertyId'));

        if ($fromRequest && Property::publiclyVisible()->whereKey($fromRequest)->exists()) {
            $id = (int) $fromRequest;
            $request->session()->put('pending_property_id', $id);

            return $id;
        }

        $fromSession = $request->session()->get('pending_property_id');
        if ($fromSession && Property::publiclyVisible()->whereKey($fromSession)->exists()) {
            return (int) $fromSession;
        }

        return null;
    }
}
