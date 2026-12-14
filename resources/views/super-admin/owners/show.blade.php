@extends('layouts.super-admin')

@section('title', ($profile?->business_name ?? $owner->name) . ' — Owner Profile')
@section('page', 'owners')
@section('page_title', $profile?->business_name ?? $owner->name)
@section('breadcrumb', 'NexGenDev / Owners / Profile')

@section('content')
@php
  $approval = $profile?->approval_status ?? 'pending';
  $acct = ($profile?->account_status === 'suspended' || ! $owner->is_active) ? 'suspended' : 'active';
  $appBadge = match($approval) {
    'approved' => 'badge-paid',
    'rejected' => 'badge-overdue',
    default => 'badge-pending',
  };
@endphp

<div class="page-header">
  <div>
    <h2>{{ $profile?->business_name ?? $owner->name }}</h2>
    <p>Owner: {{ $owner->name }} · {{ $owner->email }} · {{ $profile?->contact_number ?? $owner->mobile }}</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('super-admin.owners.index') }}" class="btn btn-secondary">Back to Owners</a>
    <a href="{{ route('super-admin.owners.edit', $owner) }}" class="btn btn-secondary">Edit Owner</a>
    @if($approval !== 'approved')
      <form method="POST" action="{{ route('super-admin.owners.approve', $owner) }}" style="display:inline;">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-primary">Approve Owner</button>
      </form>
    @endif
    <form method="POST" action="{{ route('super-admin.owners.toggle-status', $owner) }}" style="display:inline;">
      @csrf
      @method('PATCH')
      <button type="submit" class="btn btn-secondary">{{ $acct === 'active' ? 'Suspend Account' : 'Activate Account' }}</button>
    </form>
  </div>
</div>

<section class="kpi-grid kpi-grid-4">
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Total Properties</span></div>
    <div class="kpi-value">{{ $metrics['propertiesCount'] }}</div>
    <div class="kpi-meta">{{ $metrics['availableCount'] }} available for booking</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Active Tenants</span></div>
    <div class="kpi-value">{{ $metrics['activeTenantsCount'] }}</div>
    <div class="kpi-meta">Occupied properties</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Bookings Received</span></div>
    <div class="kpi-value">{{ $metrics['bookingsCount'] }}</div>
    <div class="kpi-meta">{{ $metrics['pendingBookingsCount'] }} pending decision</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Account Status</span>
      <span class="badge {{ $appBadge }}">{{ ucfirst($approval) }}</span>
    </div>
    <div class="kpi-value">{{ ucfirst($acct) }}</div>
    <div class="kpi-meta">{{ $profile?->city ?: 'City not set' }}</div>
  </div>
</section>

<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Owner Business Profile</h3>
      <p class="card-subtitle">Verification details and public contact information</p>
    </div>
  </div>
  <div class="card-body">
    <div class="detail-grid">
      <div class="detail-card"><div class="detail-item-label">Business Name</div><div class="detail-item-value">{{ $profile?->business_name ?? '—' }}</div></div>
      <div class="detail-card"><div class="detail-item-label">Owner Name</div><div class="detail-item-value">{{ $owner->name }}</div></div>
      <div class="detail-card"><div class="detail-item-label">Login Email</div><div class="detail-item-value">{{ $owner->email }}</div></div>
      <div class="detail-card"><div class="detail-item-label">Public Inquiry Email</div><div class="detail-item-value">{{ $profile?->public_email ?: '—' }}</div></div>
      <div class="detail-card"><div class="detail-item-label">Contact Mobile</div><div class="detail-item-value">{{ $profile?->contact_number ?? $owner->mobile ?? '—' }}</div></div>
      <div class="detail-card"><div class="detail-item-label">City</div><div class="detail-item-value">{{ $profile?->city ?: '—' }}</div></div>
      <div class="detail-card full"><div class="detail-item-label">Address</div><div class="detail-item-value">{{ $profile?->address ?: '—' }}</div></div>
    </div>
  </div>
</section>

<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Properties Owned by {{ $owner->name }}</h3>
      <p class="card-subtitle">All non-archived listings under this owner account</p>
    </div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Property</th>
          <th>Location</th>
          <th>Monthly Rent</th>
          <th>Occupancy</th>
          <th>Listing Approval</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($properties as $prop)
          <tr>
            <td>
              <div class="cell-primary">
                <img src="{{ $prop->primary_image_url }}" alt="{{ $prop->name }}" class="prop-thumb" />
                <div>
                  <span class="cell-title">{{ $prop->name }}</span>
                  <span class="cell-sub">{{ $prop->type }}</span>
                </div>
              </div>
            </td>
            <td>{{ $prop->location }}</td>
            <td>₹{{ number_format($prop->monthly_rent, 0) }}</td>
            <td><span class="badge {{ $prop->status === 'Available' ? 'badge-available' : 'badge-rented' }}">{{ $prop->status }}</span></td>
            <td>
              <span class="badge {{ $prop->listing_status === 'approved' && $prop->is_active ? 'badge-paid' : ($prop->listing_status === 'rejected' ? 'badge-overdue' : 'badge-pending') }}">
                {{ ucfirst($prop->listing_status) }} {{ $prop->is_active ? '' : '(Inactive)' }}
              </span>
            </td>
            <td>
              <div class="table-actions">
                <a href="{{ route('super-admin.properties.show', $prop) }}" class="btn btn-secondary btn-sm">Inspect</a>
                @if($prop->listing_status !== 'approved')
                  <form method="POST" action="{{ route('super-admin.properties.approve', $prop) }}" style="display:inline;">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                  </form>
                @endif
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-muted" style="text-align:center;padding:24px;">This owner has not added any properties yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $properties->links('partials.pagination') }}
</section>

<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Owner Booking Activity</h3>
      <p class="card-subtitle">All booking requests routed to this owner</p>
    </div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Reference</th>
          <th>Customer</th>
          <th>Property</th>
          <th>Move-in</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        @forelse($recentBookings as $bk)
          <tr>
            <td>{{ $bk->reference_no }}</td>
            <td>{{ $bk->customer_name }} ({{ $bk->email }})</td>
            <td>{{ $bk->property?->name ?? 'Property' }}</td>
            <td>{{ $bk->move_in_date?->format('d M Y') }}</td>
            <td><span class="badge {{ $bk->status === 'Approved' ? 'badge-paid' : ($bk->status === 'Rejected' ? 'badge-overdue' : 'badge-pending') }}">{{ $bk->status }}</span></td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="text-muted" style="text-align:center;padding:24px;">No booking activity yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $recentBookings->links('partials.pagination') }}
</section>
@endsection
