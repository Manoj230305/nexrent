@extends('layouts.super-admin')

@php
  $isEdit = (bool) $owner;
  $prof = $owner?->ownerProfile;
@endphp

@section('title', ($isEdit ? 'Edit Owner' : 'Add Owner') . ' — NexGenDev Super Admin')
@section('page', 'owners')
@section('page_title', $isEdit ? 'Edit Property Owner' : 'Add Property Owner')
@section('breadcrumb', 'NexGenDev / Owners / ' . ($isEdit ? 'Edit' : 'Add'))

@section('content')
<div class="page-header">
  <div>
    <h2>{{ $isEdit ? 'Edit Owner: ' . $owner->name : 'Register New Property Owner' }}</h2>
    <p>{{ $isEdit ? 'Update owner profile details, approval status, and account access.' : 'Create a verified owner account directly from the Super Admin console.' }}</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('super-admin.owners.index') }}" class="btn btn-secondary">Back to Owners</a>
  </div>
</div>

<form method="POST" action="{{ $isEdit ? route('super-admin.owners.update', $owner) : route('super-admin.owners.store') }}" novalidate>
  @csrf
  @if($isEdit)
    @method('PUT')
  @endif

  <div class="form-workspace-grid">
    <div class="form-workspace-col">
      <section class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Owner &amp; Business Details</h3>
            <p class="card-subtitle">Account identity and public-facing business details</p>
          </div>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label for="ownerName" class="form-label">Owner Full Name <span class="required-star">*</span></label>
              <input type="text" id="ownerName" name="name" value="{{ old('name', $owner?->name) }}" class="form-control @error('name') is-invalid @enderror" required />
              @error('name')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="businessName" class="form-label">Business / Portfolio Name <span class="required-star">*</span></label>
              <input type="text" id="businessName" name="business_name" value="{{ old('business_name', $prof?->business_name) }}" class="form-control @error('business_name') is-invalid @enderror" required />
              @error('business_name')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="ownerEmail" class="form-label">Login Email <span class="required-star">*</span></label>
              <input type="email" id="ownerEmail" name="email" value="{{ old('email', $owner?->email) }}" class="form-control @error('email') is-invalid @enderror" required />
              @error('email')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="ownerMobile" class="form-label">Contact Mobile <span class="required-star">*</span></label>
              <input type="tel" id="ownerMobile" name="mobile" value="{{ old('mobile', $prof?->contact_number ?? $owner?->mobile) }}" class="form-control @error('mobile') is-invalid @enderror" required />
              @error('mobile')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="publicEmail" class="form-label">Public Inquiry Email</label>
              <input type="email" id="publicEmail" name="public_email" value="{{ old('public_email', $prof?->public_email) }}" class="form-control @error('public_email') is-invalid @enderror" />
              @error('public_email')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="ownerCity" class="form-label">City <span class="required-star">*</span></label>
              <input type="text" id="ownerCity" name="city" value="{{ old('city', $prof?->city) }}" class="form-control @error('city') is-invalid @enderror" required />
              @error('city')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group full-width">
              <label for="ownerAddress" class="form-label">Address</label>
              <input type="text" id="ownerAddress" name="address" value="{{ old('address', $prof?->address) }}" class="form-control @error('address') is-invalid @enderror" />
              @error('address')<div class="form-error">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>
      </section>
    </div>

    <div class="form-workspace-col">
      <section class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Access &amp; Credentials</h3>
            <p class="card-subtitle">Approval state, account status, and login password</p>
          </div>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label for="approvalStatus" class="form-label">Approval Status <span class="required-star">*</span></label>
              <select id="approvalStatus" name="approval_status" class="form-control" required>
                <option value="approved" @selected(old('approval_status', $prof?->approval_status ?? 'approved') === 'approved')>Approved</option>
                <option value="pending" @selected(old('approval_status', $prof?->approval_status) === 'pending')>Pending</option>
                <option value="rejected" @selected(old('approval_status', $prof?->approval_status) === 'rejected')>Rejected</option>
              </select>
            </div>

            <div class="form-group">
              <label for="accountStatus" class="form-label">Account Status <span class="required-star">*</span></label>
              <select id="accountStatus" name="account_status" class="form-control" required>
                <option value="active" @selected(old('account_status', $prof?->account_status ?? 'active') === 'active')>Active</option>
                <option value="suspended" @selected(old('account_status', $prof?->account_status) === 'suspended')>Suspended</option>
              </select>
            </div>

            <div class="form-group">
              <label for="ownerPassword" class="form-label">{{ $isEdit ? 'New Password (optional)' : 'Password' }} @if(! $isEdit)<span class="required-star">*</span>@endif</label>
              <input type="password" id="ownerPassword" name="password" class="form-control @error('password') is-invalid @enderror" @required(! $isEdit) />
              @error('password')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="ownerPasswordConfirm" class="form-label">Confirm Password</label>
              <input type="password" id="ownerPasswordConfirm" name="password_confirmation" class="form-control" @required(! $isEdit) />
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>

  <div class="form-footer-bar">
    <span class="form-footer-note">Approved &amp; active owners can manage properties, tenants, bookings, and rent immediately.</span>
    <div class="form-footer-actions">
      <a href="{{ route('super-admin.owners.index') }}" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Update Owner' : 'Create Owner' }}</button>
    </div>
  </div>
</form>
@endsection
