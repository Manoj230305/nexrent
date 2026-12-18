<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OwnerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $owner = Auth::user()->load('ownerProfile');

        return view('admin.settings.index', [
            'activePage' => 'settings',
            'owner' => $owner,
            'profile' => $owner->resolvedOwnerProfile(),
        ]);
    }

    public function updateBusiness(Request $request): RedirectResponse
    {
        $owner = Auth::user();

        if ($owner->owner_id !== null) {
            abort(403, 'Only the primary owner can update portfolio business settings.');
        }

        $data = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:255'],
            'public_email' => ['nullable', 'email', 'max:255'],
            'contact_number' => ['required', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'contact_number.regex' => 'Enter a valid 10-digit public inquiry phone number.',
        ]);

        DB::transaction(function () use ($owner, $data) {
            $cleanPhone = preg_replace('/\s+/', '', $data['contact_number']);

            OwnerProfile::updateOrCreate(
                ['user_id' => $owner->id],
                [
                    'business_name' => trim($data['business_name']),
                    'owner_name' => $owner->name,
                    'contact_number' => $cleanPhone,
                    'public_email' => ! empty($data['public_email']) ? strtolower(trim($data['public_email'])) : null,
                    'city' => isset($data['city']) && trim($data['city']) !== '' ? trim($data['city']) : null,
                    'address' => isset($data['address']) && trim($data['address']) !== '' ? trim($data['address']) : null,
                ]
            );
            $owner->unsetRelation('ownerProfile');
        });

        return back()->with('success', 'Business & public contact settings updated.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $owner = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'business_name' => ['nullable', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($owner->id)],
            'mobile' => ['required', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
            'public_email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
        ]);

        DB::transaction(function () use ($owner, $data) {
            $cleanMobile = preg_replace('/\s+/', '', $data['mobile']);
            $owner->update([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'mobile' => $cleanMobile,
            ]);

            if ($owner->owner_id === null) {
                $existing = OwnerProfile::where('user_id', $owner->id)->first();
                OwnerProfile::updateOrCreate(
                    ['user_id' => $owner->id],
                    [
                        'business_name' => ! empty($data['business_name']) ? trim($data['business_name']) : ($existing?->business_name ?: trim($data['name']) . ' Rentals'),
                        'owner_name' => trim($data['name']),
                        'contact_number' => $existing?->contact_number ?: $cleanMobile,
                        'public_email' => ! empty($data['public_email']) ? strtolower(trim($data['public_email'])) : $existing?->public_email,
                        'city' => array_key_exists('city', $data) ? trim((string) $data['city']) : $existing?->city,
                        'address' => array_key_exists('address', $data) ? trim((string) $data['address']) : $existing?->address,
                    ]
                );
                $owner->unsetRelation('ownerProfile');
            }
        });

        return back()->with('success', 'Owner profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        Auth::user()->update([
            'password' => $data['password'],
        ]);

        return back()->with('success', 'Owner password updated successfully.');
    }
}
