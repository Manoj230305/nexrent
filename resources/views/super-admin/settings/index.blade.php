@extends('layouts.super-admin')

@section('title', 'Platform Settings — NexGenDev Super Admin')
@section('page', 'settings')
@section('page_title', 'Platform Settings')
@section('breadcrumb', 'NexGenDev / Super Admin / Settings')

@section('content')
<div class="page-header">
  <div>
    <h2>Platform Configuration &amp; Super Admin Profile</h2>
    <p>Configure onboarding rules, listing moderation, public support contacts, and your Super Admin credentials.</p>
  </div>
</div>

<section class="card" style="margin-bottom:24px;">
  <div class="card-header">
    <div>
      <h3 class="card-title">Platform Governance Settings</h3>
      <p class="card-subtitle">Global rules applied across the User Portal and Owner onboarding</p>
    </div>
  </div>
  <div class="card-body">
    <form method="POST" action="{{ route('super-admin.settings.platform') }}" novalidate>
      @csrf
      @method('PUT')

      <div class="form-grid-3" style="margin-bottom:16px;">
        <div class="form-group">
          <label for="platformName" class="form-label">Platform Name <span class="required-star">*</span></label>
          <input type="text" id="platformName" name="platform_name" value="{{ old('platform_name', $settings['platform_name']) }}" class="form-control" required />
        </div>
        <div class="form-group">
          <label for="supportEmail" class="form-label">Public Support Email <span class="required-star">*</span></label>
          <input type="email" id="supportEmail" name="support_email" value="{{ old('support_email', $settings['support_email']) }}" class="form-control" required />
        </div>
        <div class="form-group">
          <label for="supportPhone" class="form-label">Public Support Phone <span class="required-star">*</span></label>
          <input type="text" id="supportPhone" name="support_phone" value="{{ old('support_phone', $settings['support_phone']) }}" class="form-control" required />
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label class="toggle-field-card" for="requireOwnerApproval">
            <div>
              <span class="toggle-field-title">Require Owner Registration Approval</span>
              <span class="toggle-field-sub">New property owners must be approved before accessing Owner Admin</span>
            </div>
            <span class="toggle-switch">
              <input type="checkbox" id="requireOwnerApproval" name="require_owner_approval" value="1" @checked($settings['require_owner_approval']) />
              <span class="toggle-slider"></span>
            </span>
          </label>
        </div>

        <div class="form-group">
          <label class="toggle-field-card" for="requireListingApproval">
            <div>
              <span class="toggle-field-title">Require Property Listing Approval</span>
              <span class="toggle-field-sub">New properties require Super Admin approval before appearing publicly</span>
            </div>
            <span class="toggle-switch">
              <input type="checkbox" id="requireListingApproval" name="require_listing_approval" value="1" @checked($settings['require_listing_approval']) />
              <span class="toggle-slider"></span>
            </span>
          </label>
        </div>
      </div>

      <div class="form-actions" style="margin-top:18px;">
        <button type="submit" class="btn btn-primary">Save Platform Settings</button>
      </div>
    </form>
  </div>
</section>

<section class="settings-grid">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Super Admin Profile</h3>
        <p class="card-subtitle">NexGenDev administrator details</p>
      </div>
    </div>
    <div class="card-body">
      <form method="POST" action="{{ route('super-admin.settings.profile') }}" class="settings-form" novalidate>
        @csrf
        @method('PUT')
        <div class="form-group">
          <label for="saName" class="form-label">Full Name <span class="required-star">*</span></label>
          <input type="text" id="saName" name="name" value="{{ old('name', $admin->name) }}" class="form-control @error('name') is-invalid @enderror" required />
          @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label for="saEmail" class="form-label">Email Address <span class="required-star">*</span></label>
          <input type="email" id="saEmail" name="email" value="{{ old('email', $admin->email) }}" class="form-control @error('email') is-invalid @enderror" required />
          @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label for="saMobile" class="form-label">Mobile Number</label>
          <input type="tel" id="saMobile" name="mobile" value="{{ old('mobile', $admin->mobile) }}" class="form-control" />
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
        <p class="card-subtitle">Update your Super Admin password</p>
      </div>
    </div>
    <div class="card-body">
      <form method="POST" action="{{ route('super-admin.settings.password') }}" class="settings-form" novalidate>
        @csrf
        @method('PUT')
        <div class="form-group">
          <label for="saCurrentPw" class="form-label">Current Password <span class="required-star">*</span></label>
          <input type="password" id="saCurrentPw" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required />
          @error('current_password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label for="saNewPw" class="form-label">New Password <span class="required-star">*</span></label>
          <input type="password" id="saNewPw" name="password" class="form-control @error('password') is-invalid @enderror" required />
          @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label for="saConfirmPw" class="form-label">Confirm Password <span class="required-star">*</span></label>
          <input type="password" id="saConfirmPw" name="password_confirmation" class="form-control" required />
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Update Password</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
