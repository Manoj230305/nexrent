@extends('layouts.super-admin')

@section('title', $property->name . ' — Property Oversight')
@section('page', 'properties')
@section('page_title', $property->name)
@section('breadcrumb', 'NexGenDev / Properties / Details')

@section('content')
@php
  $owner = $property->owner;
  $ownerProfile = $owner?->ownerProfile;
  $ownerApproval = $ownerProfile?->approval_status ?? 'pending';
  $ownerAccount = ($ownerProfile?->account_status === 'suspended' || ($owner && ! $owner->is_active)) ? 'suspended' : 'active';
  $ownerParts = preg_split('/\s+/', trim($ownerProfile?->business_name ?? $owner?->name ?? 'OW'));
  $ownerInitials = count($ownerParts) === 1
      ? strtoupper(substr($ownerParts[0], 0, 2))
      : strtoupper(substr($ownerParts[0], 0, 1) . substr(end($ownerParts), 0, 1));

  $listingBadge = match($property->listing_status) {
      'approved' => 'badge-paid',
      'rejected' => 'badge-overdue',
      default => 'badge-pending',
  };
@endphp

<div class="page-header">
  <div>
    <h2>{{ $property->name }}</h2>
    <p>{{ $property->location }} · Listed by {{ $ownerProfile?->business_name ?? $owner?->name ?? 'Unassigned' }}</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('super-admin.properties.index') }}" class="btn btn-secondary">Back to Properties</a>
    @if($property->listing_status !== 'approved')
      <form method="POST" action="{{ route('super-admin.properties.approve', $property) }}" style="display:inline;">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-primary">Approve Listing</button>
      </form>
    @endif
    @if($property->listing_status !== 'rejected')
      <button
        type="button"
        class="btn btn-secondary js-reject-listing-btn"
        data-action="{{ route('super-admin.properties.reject', $property) }}"
        data-name="{{ $property->name }}"
      >Reject Listing</button>
    @endif
    <form method="POST" action="{{ route('super-admin.properties.toggle-active', $property) }}" style="display:inline;">
      @csrf
      @method('PATCH')
      <button type="submit" class="btn {{ $property->is_active ? 'btn-secondary' : 'btn-primary' }}">
        {{ $property->is_active ? 'Deactivate' : 'Activate' }}
      </button>
    </form>
  </div>
</div>

<!-- Top Summary KPI Strip -->
<section class="kpi-grid kpi-grid-4">
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Monthly Rent</span>
    </div>
    <div class="kpi-value">₹{{ number_format($property->monthly_rent, 0) }}</div>
    <div class="kpi-meta">Security deposit: ₹{{ number_format($property->security_deposit, 0) }}</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Configuration</span>
      <span class="kpi-tag">{{ $property->type }}</span>
    </div>
    <div class="kpi-value">{{ $property->type === 'Shops' ? ($property->bathrooms . ' Bath') : ($property->bedrooms . ' BHK') }}</div>
    <div class="kpi-meta">{{ $property->area_sqft ? $property->area_sqft . ' sq.ft' : 'Standard size' }} · {{ $property->bathrooms }} Bath</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Occupancy</span>
      <span class="badge {{ $property->status === 'Available' ? 'badge-available' : 'badge-rented' }}">{{ $property->status }}</span>
    </div>
    <div class="kpi-value">{{ $property->activeTenant ? 'Occupied' : 'Vacant' }}</div>
    <div class="kpi-meta">{{ $property->activeTenant ? 'Tenant: ' . $property->activeTenant->name : 'Ready for customer booking' }}</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Listing Oversight</span>
      <span class="badge {{ $listingBadge }}">{{ ucfirst($property->listing_status) }}</span>
    </div>
    <div class="kpi-value">{{ $property->is_active ? 'Active' : 'Inactive' }}</div>
    <div class="kpi-meta">
      @if($property->isPubliclyVisible(false))
        Visible on User Portal
      @else
        Hidden from User Portal
      @endif
    </div>
  </div>
</section>

<!-- Balanced Two-Column Workspace -->
<div class="form-workspace-grid">
  <!-- Left Column: Media Gallery, Specifications & Description -->
  <div class="form-workspace-col">
    <section class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Media &amp; Specifications</h3>
          <p class="card-subtitle">Photos, room layout, and property address</p>
        </div>
        @if($property->is_featured)
          <span class="kpi-tag">Featured</span>
        @endif
      </div>
      <div class="card-body">
        <div style="background:var(--bg-subtle);border:1px solid var(--border-color);border-radius:12px;overflow:hidden;margin-bottom:14px;">
          <img
            id="saHeroImg"
            src="{{ $property->primary_image_url }}"
            alt="{{ $property->name }}"
            style="width:100%;height:260px;object-fit:cover;display:block;"
          />
        </div>

        @if($property->images->count() > 1)
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;">
            @foreach($property->images as $idx => $img)
              <button
                type="button"
                class="js-sa-thumb"
                data-src="{{ $img->url }}"
                style="padding:2px;border:2px solid {{ $idx === 0 ? 'var(--primary)' : 'var(--border-color)' }};border-radius:8px;background:#fff;cursor:pointer;"
                aria-label="View photo {{ $idx + 1 }}"
              >
                <img src="{{ $img->url }}" alt="{{ $property->name }}" style="width:72px;height:50px;object-fit:cover;border-radius:6px;display:block;" />
              </button>
            @endforeach
          </div>
        @endif

        <div class="detail-grid">
          <div class="detail-card">
            <div class="detail-item-label">Property Type</div>
            <div class="detail-item-value">{{ $property->type }}</div>
          </div>
          <div class="detail-card">
            <div class="detail-item-label">Built-up Area</div>
            <div class="detail-item-value">{{ $property->area_sqft ? $property->area_sqft . ' sq.ft' : '—' }}</div>
          </div>
          <div class="detail-card">
            <div class="detail-item-label">Rooms</div>
            <div class="detail-item-value">{{ $property->type === 'Shops' ? ($property->bathrooms . ' Bath') : ($property->bedrooms . ' Bed · ' . $property->bathrooms . ' Bath') }}</div>
          </div>
          <div class="detail-card">
            <div class="detail-item-label">Furnishing</div>
            <div class="detail-item-value">{{ $property->furnishing ?: 'Standard' }}</div>
          </div>
          <div class="detail-card full">
            <div class="detail-item-label">Full Address</div>
            <div class="detail-item-value">{{ $property->address }}</div>
          </div>
        </div>
      </div>
    </section>

    <section class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Description &amp; Amenities</h3>
          <p class="card-subtitle">Public listing summary and included facilities</p>
        </div>
      </div>
      <div class="card-body">
        @if($property->listing_rejection_reason)
          <div style="margin-bottom:16px;padding:12px 14px;border-radius:10px;background:var(--status-overdue-bg);border:1px solid var(--status-overdue-border);color:var(--status-overdue-text);font-size:0.86rem;">
            <strong>Rejection Reason:</strong> {{ $property->listing_rejection_reason }}
          </div>
        @endif

        <p style="color:var(--text-secondary);line-height:1.65;font-size:0.93rem;margin-bottom:16px;">
          {{ $property->description }}
        </p>

        <div>
          <div class="detail-item-label" style="margin-bottom:8px;">Amenities</div>
          @if(! empty($property->amenities))
            <div class="chip-list">
              @foreach($property->amenities as $amenity)
                <span class="chip">{{ $amenity }}</span>
              @endforeach
            </div>
          @else
            <span class="text-muted" style="font-size:0.88rem;">No amenities listed.</span>
          @endif
        </div>
      </div>
    </section>
  </div>

  <!-- Right Column: Owner Profile Card + Booking Activity Card -->
  <div class="form-workspace-col">
    <section class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Property Owner</h3>
          <p class="card-subtitle">Account verification and contact profile</p>
        </div>
        @if($owner)
          <a href="{{ route('super-admin.owners.show', $owner) }}" class="btn btn-secondary btn-sm">Open Profile</a>
        @endif
      </div>
      <div class="card-body">
        @if($owner)
          <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border-radius:12px;background:var(--bg-subtle);border:1px solid var(--border-color);margin-bottom:16px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:12px;">
              <span class="avatar-circle">{{ $ownerInitials }}</span>
              <div>
                <div style="font-weight:700;font-size:0.98rem;color:var(--text-primary);">{{ $ownerProfile?->business_name ?? $owner->name }}</div>
                <div style="font-size:0.82rem;color:var(--text-muted);">{{ $owner->name }} · {{ $ownerProfile?->city ?: 'India' }}</div>
              </div>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <span class="badge {{ $ownerApproval === 'approved' ? 'badge-paid' : ($ownerApproval === 'rejected' ? 'badge-overdue' : 'badge-pending') }}">{{ ucfirst($ownerApproval) }}</span>
              <span class="badge {{ $ownerAccount === 'active' ? 'badge-active' : 'badge-overdue' }}">{{ ucfirst($ownerAccount) }}</span>
            </div>
          </div>

          <div class="detail-grid">
            <div class="detail-card">
              <div class="detail-item-label">Login Email</div>
              <div class="detail-item-value" style="font-size:0.86rem;word-break:break-word;">{{ $owner->email }}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Contact Mobile</div>
              <div class="detail-item-value">{{ $ownerProfile?->contact_number ?? $owner->mobile ?? '—' }}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Public Email</div>
              <div class="detail-item-value" style="font-size:0.86rem;word-break:break-word;">{{ $ownerProfile?->public_email ?: '—' }}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Current Tenant</div>
              <div class="detail-item-value">{{ $property->activeTenant?->name ?? 'Unoccupied' }}</div>
            </div>
          </div>
        @else
          <p class="text-muted">No owner assigned to this property.</p>
        @endif
      </div>
    </section>

    <section class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Booking Requests</h3>
          <p class="card-subtitle">{{ $bookings->total() }} total inquiry(s) for this property</p>
        </div>
      </div>

      @if($bookings->isNotEmpty())
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Reference &amp; Customer</th>
                <th>Move-in</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach($bookings as $bk)
                @php
                  $bkBadge = match($bk->status) {
                    'Approved' => 'badge-paid',
                    'Rejected' => 'badge-overdue',
                    default => 'badge-pending',
                  };
                @endphp
                <tr>
                  <td>
                    <span class="cell-title">{{ $bk->reference_no }}</span>
                    <span class="cell-sub">{{ $bk->customer_name }} · {{ $bk->rental_duration }}</span>
                  </td>
                  <td>{{ $bk->move_in_date?->format('d M Y') }}</td>
                  <td><span class="badge {{ $bkBadge }}">{{ $bk->status }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        {{ $bookings->links('partials.pagination') }}
      @else
        <div class="card-body" style="padding:26px;text-align:center;">
          <p class="text-muted" style="font-size:0.88rem;">No booking requests have been submitted for this property yet.</p>
        </div>
      @endif
    </section>
  </div>
</div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const ui = window.RentNestAdminUI;
    const heroImg = document.getElementById('saHeroImg');

    document.querySelectorAll('.js-sa-thumb').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (heroImg) heroImg.src = btn.dataset.src;
        document.querySelectorAll('.js-sa-thumb').forEach(function (b) {
          b.style.borderColor = b === btn ? 'var(--primary)' : 'var(--border-color)';
        });
      });
    });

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
              Provide a reason for rejecting <strong>${ui.escapeHtml(propName)}</strong>:
            </p>
            <div class="form-group">
              <textarea name="listing_rejection_reason" class="form-control" rows="3" placeholder="Enter rejection reason..."></textarea>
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
