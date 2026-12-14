<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\OwnerRegisterRequest;
use App\Models\OwnerProfile;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOwner()) {
            return Auth::user()->isApprovedActiveOwner()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('admin.account-status');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        if (! Auth::attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'role' => 'owner',
        ])) {
            return back()
                ->withErrors(['email' => 'Invalid owner email or password.'])
                ->withInput($request->only('email'));
        }

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'This owner account has been deactivated. Contact NexGenDev support.'])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        if (! $user->isApprovedActiveOwner()) {
            return redirect()->route('admin.account-status');
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Signed in to NexRent Owner Admin Portal.');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOwner()) {
            return Auth::user()->isApprovedActiveOwner()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('admin.account-status');
        }

        return view('admin.auth.register');
    }

    public function register(OwnerRegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $requireApproval = PlatformSetting::requireOwnerApproval();

        $user = DB::transaction(function () use ($data, $requireApproval) {
            $owner = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'mobile' => preg_replace('/\s+/', '', $data['mobile']),
                'role' => 'owner',
                'is_active' => true,
                'password' => $data['password'],
            ]);

            OwnerProfile::create([
                'user_id' => $owner->id,
                'business_name' => trim($data['business_name']),
                'owner_name' => trim($data['name']),
                'contact_number' => preg_replace('/\s+/', '', $data['mobile']),
                'public_email' => ! empty($data['public_email']) ? strtolower(trim($data['public_email'])) : null,
                'city' => trim($data['city']),
                'address' => ! empty($data['address']) ? trim($data['address']) : null,
                'account_status' => 'active',
                'approval_status' => $requireApproval ? 'pending' : 'approved',
                'approved_at' => $requireApproval ? null : now(),
            ]);

            return $owner;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if (! $requireApproval) {
            return redirect()
                ->route('admin.dashboard')
                ->with('success', 'Owner account created! Welcome to NexRent.');
        }

        return redirect()
            ->route('admin.account-status')
            ->with('success', 'Registration submitted! Your account is awaiting Super Admin approval.');
    }

    public function accountStatus(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user->isApprovedActiveOwner()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.status', [
            'owner' => $user,
            'profile' => $user->resolvedOwnerProfile(),
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Signed out of Owner Admin Portal.');
    }
}
