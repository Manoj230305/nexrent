<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('super-admin.settings.index', [
            'activePage' => 'settings',
            'admin' => Auth::user(),
            'settings' => [
                'platform_name' => PlatformSetting::getValue('platform_name', 'NexRent'),
                'support_email' => PlatformSetting::getValue('support_email', config('app.contact.email', 'chiwakumar1972@gmail.com')),
                'support_phone' => PlatformSetting::getValue('support_phone', '+91 9842694134'),
                'require_owner_approval' => PlatformSetting::requireOwnerApproval(),
                'require_listing_approval' => PlatformSetting::requireListingApproval(),
            ],
        ]);
    }

    public function updatePlatform(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'min:2', 'max:120'],
            'support_email' => ['required', 'email', 'max:255'],
            'support_phone' => ['required', 'string', 'min:6', 'max:40'],
            'require_owner_approval' => ['nullable', 'boolean'],
            'require_listing_approval' => ['nullable', 'boolean'],
        ]);

        PlatformSetting::setValue('platform_name', trim($data['platform_name']), 'string');
        PlatformSetting::setValue('support_email', strtolower(trim($data['support_email'])), 'string');
        PlatformSetting::setValue('support_phone', trim($data['support_phone']), 'string');
        PlatformSetting::setValue('require_owner_approval', $request->boolean('require_owner_approval'), 'boolean');
        PlatformSetting::setValue('require_listing_approval', $request->boolean('require_listing_approval'), 'boolean');

        return back()->with('success', 'Platform configuration updated.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $admin = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'mobile' => ['nullable', 'string', 'max:20'],
        ]);

        $admin->update([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'mobile' => ! empty($data['mobile']) ? preg_replace('/\s+/', '', $data['mobile']) : null,
        ]);

        return back()->with('success', 'Super Admin profile updated.');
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

        return back()->with('success', 'Super Admin password updated successfully.');
    }
}
