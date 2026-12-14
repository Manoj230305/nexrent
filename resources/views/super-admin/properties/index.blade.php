@extends('layouts.super-admin')

@section('title', 'Property Oversight — NexGenDev Super Admin')
@section('page', 'properties')
@section('page_title', 'Property Oversight')
@section('breadcrumb', 'NexGenDev / Super Admin / Properties')

@section('content')
<div class="page-header">
  <div>
    <h2>All Platform Properties</h2>
    <p>Filter listings by owner, location, occupancy, and approval status. Properties require Super Admin approval before going live.</p>
  </div>
</div>

<section class="kpi-grid kpi-grid-4">
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Total Properties</span></div>
    <div class="kpi-value">{{ $counts['total'] }}</div>
    <div class="kpi-meta">Across all owners</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Available</span></div>
    <div class="kpi-value">{{ $counts['available'] }}</div>
    <div class="kpi-meta">Ready for booking</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Pending Approval</span>
      <span class="kpi-tag {{ $counts['pendingApproval'] > 0 ? 'warn' : '' }}">{{ $counts['pendingApproval'] > 0 ? 'Action' : 'Clear' }}</span>
    </div>
    <div class="kpi-value">{{ $counts['pendingApproval'] }}</div>
    <div class="kpi-meta">Listing moderation queue</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Deactivated</span></div>
    <div class="kpi-value">{{ $counts['inactive'] }}</div>
    <div class="kpi-meta">Hidden by platform admin</div>
  </div>
</section>

<section class="card">
  <form method="GET" action="{{ route('super-admin.properties.index') }}" class="toolbar">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search by property name, location, address, or type..." />
    </div>

    <div class="filter-group">
      <select name="owner_id" class="filter-select" aria-label="Filter by owner" onchange="this.form.submit()">
        <option value="All">All Owners</option>
        @foreach($owners as $own)
          <option value="{{ $own->id }}" @selected($filters['owner_id'] === (string) $own->id)>
            {{ $own->ownerProfile?->business_name ?? $own->name }}
          </option>
        @endforeach
      </select>

      <select name="location" class="filter-select" aria-label="Filter by location" onchange="this.form.submit()">
        <option value="All">All Locations</option>
        @foreach($locations as $loc)
          <option value="{{ $loc }}" @selected($filters['location'] === $loc)>{{ $loc }}</option>
        @endforeach
      </select>

      <select name="status" class="filter-select" aria-label="Filter by occupancy" onchange="this.form.submit()">
        <option value="All" @selected($filters['status'] === 'All')>All Occupancy</option>
        <option value="Available" @selected($filters['status'] === 'Available')>Available</option>
        <option value="Rented" @selected($filters['status'] === 'Rented')>Rented</option>
      </select>

      <select name="listing_status" class="filter-select" aria-label="Filter by approval status" onchange="this.form.submit()">
        <option value="All" @selected($filters['listing_status'] === 'All')>All Approvals</option>
        <option value="pending" @selected($filters['listing_status'] === 'pending')>Pending</option>
        <option value="approved" @selected($filters['listing_status'] === 'approved')>Approved</option>
        <option value="rejected" @selected($filters['listing_status'] === 'rejected')>Rejected</option>
      </select>

      <select name="visibility" class="filter-select" aria-label="Filter by visibility" onchange="this.form.submit()">
        <option value="All" @selected($filters['visibility'] === 'All')>Active &amp; Inactive</option>
        <option value="active" @selected($filters['visibility'] === 'active')>Active Only</option>
        <option value="deactivated" @selected($filters['visibility'] === 'deactivated')>Deactivated Only</option>
        <option value="archived" @selected($filters['visibility'] === 'archived')>Archived</option>
      </select>

      @if($filters['q'] !== '' || $filters['owner_id'] !== 'All' || $filters['location'] !== 'All' || $filters['status'] !== 'All' || $filters['listing_status'] !== 'All' || $filters['visibility'] !== 'All')
        <a href="{{ route('super-admin.properties.index') }}" class="btn btn-secondary btn-sm">Clear</a>
      @endif
    </div>
  </form>

  @if($properties->isNotEmpty())
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Property</th>
            <th>Owner</th>
            <th>Location &amp; Rent</th>
            <th>Occupancy</th>
            <th>Listing Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($properties as $prop)
            <tr>
              <td>
                <div class="cell-primary">
                  <img src="{{ $prop->primary_image_url }}" alt="{{ $prop->name }}" class="prop-thumb" />
                  <div>
                    <a href="{{ route('super-admin.properties.show', $prop) }}" class="cell-title" style="color:var(--primary);">{{ $prop->name }}</a>
                    <span class="cell-sub">{{ $prop->type }} · {{ $prop->type === 'Shops' ? ($prop->bathrooms . ' Bath') : ($prop->bedrooms . ' Bed · ' . $prop->bathrooms . ' Bath') }}</span>
                  </div>
                </div>
              </td>
              <td>
                @if($prop->owner)
                  <a href="{{ route('super-admin.owners.show', $prop->owner) }}" class="cell-title" style="font-weight:500;">
                    {{ $prop->owner->ownerProfile?->business_name ?? $prop->owner->name }}
                  </a>
                  <span class="cell-sub">{{ $prop->owner->name }}</span>
                @else
                  <span class="cell-sub">Unassigned</span>
                @endif
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $prop->location }}</span>
                <span class="cell-sub">₹{{ number_format($prop->monthly_rent, 0) }}/mo</span>
              </td>
              <td>
                <span class="badge {{ $prop->status === 'Available' ? 'badge-available' : 'badge-rented' }}">{{ $prop->status }}</span>
              </td>
              <td>
                <span class="badge {{ $prop->listing_status === 'approved' ? 'badge-paid' : ($prop->listing_status === 'rejected' ? 'badge-overdue' : 'badge-pending') }}">
                  {{ ucfirst($prop->listing_status) }}
                </span>
                @if(! $prop->is_active)
                  <span class="badge badge-vacated" style="margin-top:4px;display:inline-block;">Deactivated</span>
                @endif
                @if($prop->isArchived())
                  <span class="badge badge-neutral" style="margin-top:4px;display:inline-block;">Archived</span>
                @endif
              </td>
              <td>
                <div class="table-actions">
                  <a href="{{ route('super-admin.properties.show', $prop) }}" class="btn btn-secondary btn-sm">View</a>
                  @if($prop->listing_status !== 'approved')
                    <form method="POST" action="{{ route('super-admin.properties.approve', $prop) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                    </form>
                  @endif
                  @if($prop->listing_status !== 'rejected')
                    <button
                      type="button"
                      class="btn btn-secondary btn-sm js-reject-listing-btn"
                      data-action="{{ route('super-admin.properties.reject', $prop) }}"
                      data-name="{{ $prop->name }}"
                    >Reject</button>
                  @endif
                  <form method="POST" action="{{ route('super-admin.properties.toggle-active', $prop) }}" style="display:inline;">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-secondary btn-sm">{{ $prop->is_active ? 'Deactivate' : 'Activate' }}</button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $properties->links('partials.pagination') }}
  @else
    <div class="empty-state">
      <h3>No properties found</h3>
      <p>Adjust your owner, location, occupancy, or approval filters.</p>
    </div>
  @endif
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const ui = window.RentNestAdminUI;
    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.js-reject-listing-btn');
      if (!btn) return;
      const actionUrl = btn.dataset.action;
      const propName = btn.dataset.name;
      ui.openModal({
        title: 'Reject Property Listing',
        small: true,
        bodyHtml: `
          <form method="POST" action="${ui.escapeHtml(actionUrl)}" id="rejectListingForm">
            <input type="hidden" name="_token" value="{{ csrf_token() }}" />
            <input type="hidden" name="_method" value="PATCH" />
            <p style="font-size:0.88rem;color:var(--text-secondary);margin-bottom:12px;">
              Provide a reason for rejecting <strong>${ui.escapeHtml(propName)}</strong> (shown to the owner in their Property Management form):
            </p>
            <div class="form-group">
              <textarea name="listing_rejection_reason" class="form-control" rows="3" placeholder="e.g. Please upload clear interior photos and verify the street address."></textarea>
            </div>
          </form>
        `,
        footerHtml: `
          <button type="button" class="btn btn-secondary" id="cancelRejectListing">Cancel</button>
          <button type="submit" form="rejectListingForm" class="btn btn-danger">Confirm Reject</button>
        `
      });
      document.getElementById('cancelRejectListing').addEventListener('click', ui.closeModal);
    });
  });
</script>
@endpush
