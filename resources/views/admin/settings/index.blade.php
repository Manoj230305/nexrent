@extends('layouts.admin')

@section('title', 'Settings — NexRent Admin Portal')
@section('page', 'settings')
@section('page_title', 'Settings')
@section('breadcrumb', 'NexRent / Settings')

@section('content')
@php
  $parts = preg_split('/\s+/', trim($owner->name));
  $initials = count($parts) === 1
      ? strtoupper(substr($parts[0], 0, 2))
      : strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
@endphp

<div class="page-header">
  <div>
    <h2>Owner Settings</h2>
    <p>Manage your owner profile details, contact information, and account password.</p>
  </div>
  <div class="page-actions">
    <form method="POST" action="{{ route('admin.logout') }}">
      @csrf
      <button type="submit" class="btn btn-danger">Logout</button>
    </form>
  </div>
</div>

<section class="settings-grid">
  <!-- Owner Profile Form -->
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Owner Profile Information</h3>
        <p class="card-subtitle">Displayed in the admin topbar and owner profile</p>
      </div>
    </div>
    <div class="card-body">
      <div class="settings-profile-banner">
        <span class="avatar-circle avatar-lg">{{ $initials }}</span>
        <div>
          <div class="font-bold" style="font-size:1.05rem;">{{ $owner->name }}</div>
          <div class="text-muted" style="font-size:0.84rem;">{{ $owner->email }}</div>
        </div>
      </div>

      <form method="POST" action="{{ route('admin.settings.profile') }}" class="settings-form" novalidate>
        @csrf
        @method('PUT')
        <div class="form-group">
          <label for="ownerName" class="form-label">Owner Full Name <span class="required-star">*</span></label>
          <input type="text" id="ownerName" name="name" value="{{ old('name', $owner->name) }}" class="form-control @error('name') is-invalid @enderror" required />
          @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="businessName" class="form-label">Business / Portfolio Name</label>
          <input type="text" id="businessName" name="business_name" value="{{ old('business_name', $profile?->business_name) }}" class="form-control @error('business_name') is-invalid @enderror" />
          @error('business_name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="ownerEmail" class="form-label">Login Email Address <span class="required-star">*</span></label>
          <input type="email" id="ownerEmail" name="email" value="{{ old('email', $owner->email) }}" class="form-control @error('email') is-invalid @enderror" required />
          @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="ownerMobile" class="form-label">Contact Mobile Number <span class="required-star">*</span></label>
          <input type="tel" id="ownerMobile" name="mobile" value="{{ old('mobile', $owner->mobile) }}" class="form-control @error('mobile') is-invalid @enderror" required />
          @error('mobile')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="publicEmail" class="form-label">Public Inquiry Email</label>
          <input type="email" id="publicEmail" name="public_email" value="{{ old('public_email', $profile?->public_email) }}" class="form-control @error('public_email') is-invalid @enderror" placeholder="Shown to renters on your property pages" />
          @error('public_email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="ownerCity" class="form-label">City</label>
          <input type="text" id="ownerCity" name="city" value="{{ old('city', $profile?->city) }}" class="form-control @error('city') is-invalid @enderror" />
          @error('city')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="ownerAddress" class="form-label">Address</label>
          <input type="text" id="ownerAddress" name="address" value="{{ old('address', $profile?->address) }}" class="form-control @error('address') is-invalid @enderror" />
          @error('address')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Change Password -->
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Change Password</h3>
        <p class="card-subtitle">Update your owner login credentials</p>
      </div>
    </div>
    <div class="card-body">
      <div class="settings-profile-banner">
        <span class="settings-security-badge" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </span>
        <div>
          <div class="font-bold" style="font-size:1.05rem;">Account Security</div>
          <div class="text-muted" style="font-size:0.84rem;">Use a strong password with at least 6 characters</div>
        </div>
      </div>

      <form method="POST" action="{{ route('admin.settings.password') }}" class="settings-form" novalidate>
        @csrf
        @method('PUT')
        <div class="form-group">
          <label for="currentPassword" class="form-label">Current Password <span class="required-star">*</span></label>
          <input type="password" id="currentPassword" name="current_password" class="form-control @error('current_password') is-invalid @enderror" placeholder="Enter current password" required />
          @error('current_password')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="newPassword" class="form-label">New Password <span class="required-star">*</span></label>
          <input type="password" id="newPassword" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimum 8 characters" required />
          @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="confirmPassword" class="form-label">Confirm New Password <span class="required-star">*</span></label>
          <input type="password" id="confirmPassword" name="password_confirmation" class="form-control" placeholder="Re-enter new password" required />
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Update Password</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
