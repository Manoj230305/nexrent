@extends('layouts.admin')

@section('title', 'Owner Settings — NexRent Admin Portal')
@section('page', 'settings')
@section('page_title', 'Owner Settings')
@section('breadcrumb', 'NexRent / Owner Admin / Settings')

@section('content')
<div class="page-header">
  <div>
    <h2>Portfolio Configuration &amp; Owner Profile</h2>
    <p>Configure your public business contacts, office address, personal owner profile, and login credentials.</p>
  </div>
</div>

<section class="card" style="margin-bottom:24px;">
  <div class="card-header">
    <div>
      <h3 class="card-title">Portfolio &amp; Public Business Settings</h3>
      <p class="card-subtitle">Public business identity and inquiry contacts shown to renters on your User Portal listings</p>
    </div>
    @if($profile)
      <span class="badge {{ $profile->isApproved() && $profile->isActive() ? 'badge-success' : 'badge-warning' }}">
        {{ ucfirst($profile->approval_status) }} &middot; {{ ucfirst($profile->account_status) }}
      </span>
    @endif
  </div>
  <div class="card-body">
    <form method="POST" action="{{ route('admin.settings.business') }}" novalidate>
      @csrf
      @method('PUT')

      <div class="form-grid-3" style="margin-bottom:16px;">
        <div class="form-group">
          <label for="businessName" class="form-label">Business / Portfolio Name <span class="required-star">*</span></label>
          <input type="text" id="businessName" name="business_name" value="{{ old('business_name', $profile?->business_name) }}" class="form-control @error('business_name') is-invalid @enderror" required />
          @error('business_name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="publicEmail" class="form-label">Public Inquiry Email</label>
          <input type="email" id="publicEmail" name="public_email" value="{{ old('public_email', $profile?->public_email) }}" class="form-control @error('public_email') is-invalid @enderror" placeholder="inquiries@yourbusiness.com" />
          @error('public_email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="contactNumber" class="form-label">Public Inquiry Phone <span class="required-star">*</span></label>
          <input type="tel" id="contactNumber" name="contact_number" value="{{ old('contact_number', $profile?->contact_number ?? $owner->mobile) }}" class="form-control @error('contact_number') is-invalid @enderror" required />
          @error('contact_number')<div class="form-error">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="ownerCity" class="form-label">Primary City</label>
          <input type="text" id="ownerCity" name="city" value="{{ old('city', $profile?->city) }}" class="form-control @error('city') is-invalid @enderror" placeholder="e.g. Madurai" />
          @error('city')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="ownerAddress" class="form-label">Office / Business Address</label>
          <input type="text" id="ownerAddress" name="address" value="{{ old('address', $profile?->address) }}" class="form-control @error('address') is-invalid @enderror" placeholder="Street, locality, pincode" />
          @error('address')<div class="form-error">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="form-actions" style="margin-top:18px;">
        <button type="submit" class="btn btn-primary">Save Business Settings</button>
      </div>
    </form>
  </div>
</section>

<section class="settings-grid">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Owner Profile</h3>
        <p class="card-subtitle">Personal account &amp; login details</p>
      </div>
    </div>
    <div class="card-body">
      <form method="POST" action="{{ route('admin.settings.profile') }}" class="settings-form" novalidate>
        @csrf
        @method('PUT')
        <div class="form-group">
          <label for="ownerName" class="form-label">Full Name <span class="required-star">*</span></label>
          <input type="text" id="ownerName" name="name" value="{{ old('name', $owner->name) }}" class="form-control @error('name') is-invalid @enderror" required />
          @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label for="ownerEmail" class="form-label">Email Address <span class="required-star">*</span></label>
          <input type="email" id="ownerEmail" name="email" value="{{ old('email', $owner->email) }}" class="form-control @error('email') is-invalid @enderror" required />
          @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label for="ownerMobile" class="form-label">Mobile Number <span class="required-star">*</span></label>
          <input type="tel" id="ownerMobile" name="mobile" value="{{ old('mobile', $owner->mobile) }}" class="form-control @error('mobile') is-invalid @enderror" required />
          @error('mobile')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Update Profile</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Change Password</h3>
        <p class="card-subtitle">Update your Owner Admin password</p>
      </div>
    </div>
    <div class="card-body">
      <form method="POST" action="{{ route('admin.settings.password') }}" class="settings-form" novalidate>
        @csrf
        @method('PUT')
        <div class="form-group">
          <label for="currentPassword" class="form-label">Current Password <span class="required-star">*</span></label>
          <input type="password" id="currentPassword" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required />
          @error('current_password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label for="newPassword" class="form-label">New Password <span class="required-star">*</span></label>
          <input type="password" id="newPassword" name="password" class="form-control @error('password') is-invalid @enderror" required />
          @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label for="confirmPassword" class="form-label">Confirm Password <span class="required-star">*</span></label>
          <input type="password" id="confirmPassword" name="password_confirmation" class="form-control" required />
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Update Password</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
