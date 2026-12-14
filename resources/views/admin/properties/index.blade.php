@extends('layouts.admin')

@section('title', 'Property Management — NexRent Admin Portal')
@section('page', 'properties')
@section('page_title', 'Property Management')
@section('breadcrumb', 'NexRent / Property Management')

@section('content')
<div class="page-header">
  <div>
    <h2>Properties</h2>
    <p id="propertiesCountLabel">Showing {{ $properties->count() }} of {{ $totalCount }} properties</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('admin.properties.create') }}" class="btn btn-primary">+ Add Property</a>
  </div>
</div>

<section class="card">
  <form method="GET" action="{{ route('admin.properties.index') }}" class="toolbar" id="propertyFilterForm">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8" />
        <line x1="21" y1="21" x2="16.65" y2="16.65" />
      </svg>
      <input
        type="search"
        name="q"
        id="propertySearch"
        value="{{ $filters['q'] }}"
        placeholder="Search by property name, location, or type..."
        aria-label="Search properties"
      />
    </div>

    <div class="filter-group">
      <select name="status" id="propertyStatusFilter" class="filter-select" aria-label="Filter by availability" onchange="this.form.submit()">
        <option value="All" @selected($filters['status'] === 'All')>All Availability</option>
        <option value="Available" @selected($filters['status'] === 'Available')>Available</option>
        <option value="Rented" @selected($filters['status'] === 'Rented')>Rented</option>
      </select>

      <select name="type" id="propertyTypeFilter" class="filter-select" aria-label="Filter by property type" onchange="this.form.submit()">
        <option value="All" @selected($filters['type'] === 'All')>All Types</option>
        @foreach($types as $type)
          <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ $type }}</option>
        @endforeach
      </select>

      <select name="archived" class="filter-select" aria-label="Filter active or archived" onchange="this.form.submit()">
        <option value="active" @selected(($filters['archived'] ?? 'active') === 'active')>Active ({{ $totalCount }})</option>
        <option value="archived" @selected(($filters['archived'] ?? 'active') === 'archived')>Archived ({{ $archivedCount ?? 0 }})</option>
      </select>

      @if($filters['q'] !== '' || $filters['status'] !== 'All' || $filters['type'] !== 'All' || ($filters['archived'] ?? 'active') !== 'active')
        <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary btn-sm">Clear</a>
      @endif
    </div>
  </form>

  @if($properties->isNotEmpty())
    <div class="table-responsive" id="propertiesTableWrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Property</th>
            <th>Location</th>
            <th>Monthly Rent</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="propertiesTableBody">
          @foreach($properties as $prop)
            @php
              $payload = [
                'id' => $prop->id,
                'name' => $prop->name,
                'type' => $prop->type,
                'bedrooms' => $prop->bedrooms,
                'bathrooms' => $prop->bathrooms,
                'area_sqft' => $prop->area_sqft,
                'furnishing' => $prop->furnishing,
                'location' => $prop->location,
                'address' => $prop->address,
                'monthly_rent' => number_format($prop->monthly_rent, 0),
                'security_deposit' => number_format($prop->security_deposit, 0),
                'status' => $prop->status,
                'description' => $prop->description,
                'amenities' => $prop->amenities ?? [],
                'image' => $prop->primary_image_url,
                'tenant_name' => $prop->activeTenant?->name,
                'edit_url' => route('admin.properties.edit', $prop),
              ];
            @endphp
            <tr>
              <td>
                <div class="cell-primary">
                  <img src="{{ $prop->primary_image_url }}" alt="{{ $prop->name }}" class="prop-thumb" />
                  <div>
                    <span class="cell-title">{{ $prop->name }}</span>
                    <span class="cell-sub">{{ $prop->type }} · {{ $prop->type === 'Shops' ? ($prop->bathrooms . ' Bath') : ($prop->bedrooms . ' Bed · ' . $prop->bathrooms . ' Bath') }}</span>
                  </div>
                </div>
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $prop->location }}</span>
                <span class="cell-sub">{{ \Illuminate\Support\Str::limit($prop->address, 42) }}</span>
              </td>
              <td>
                <span class="cell-title">₹{{ number_format($prop->monthly_rent, 0) }}</span>
                <span class="cell-sub">Deposit: ₹{{ number_format($prop->security_deposit, 0) }}</span>
              </td>
              <td>
                <span class="badge {{ $prop->status === 'Available' ? 'badge-available' : 'badge-rented' }}">
                  {{ $prop->status }}
                </span>
                @if(! $prop->is_active)
                  <span class="badge badge-overdue" style="margin-top:4px;display:inline-block;">Deactivated</span>
                @elseif($prop->listing_status === 'pending')
                  <span class="badge badge-pending" style="margin-top:4px;display:inline-block;">Pending Approval</span>
                @elseif($prop->listing_status === 'rejected')
                  <span class="badge badge-overdue" style="margin-top:4px;display:inline-block;" title="{{ $prop->listing_rejection_reason }}">Rejected</span>
                @endif
              </td>
              <td>
                <div class="table-actions">
                  <button
                    type="button"
                    class="btn-icon js-view-property"
                    title="View property"
                    aria-label="View {{ $prop->name }}"
                    data-property='@json($payload)'
                  >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  </button>
                  <a href="{{ route('admin.properties.edit', $prop) }}" class="btn-icon" title="Edit property" aria-label="Edit {{ $prop->name }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                  </a>
                  @if($prop->isArchived())
                    <form method="POST" action="{{ route('admin.properties.restore', $prop) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-secondary btn-sm">Restore</button>
                    </form>
                  @else
                    <form method="POST" action="{{ route('admin.properties.archive', $prop) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-secondary btn-sm" title="Archive property">Archive</button>
                    </form>
                  @endif
                  <form method="POST" action="{{ route('admin.properties.destroy', $prop) }}" class="js-delete-property-form" data-name="{{ $prop->name }}" data-tenant="{{ $prop->activeTenant?->name ?? '' }}" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-icon danger" title="Delete property" aria-label="Delete {{ $prop->name }}">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                    </button>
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
    <div class="empty-state" id="propertiesEmptyState">
      <div class="empty-state-icon">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 21h18" />
          <path d="M5 21V7l8-4v18" />
          <path d="M19 21V11l-6-4" />
        </svg>
      </div>
      <h3>No matching properties found</h3>
      <p>Try adjusting your search keywords or clearing the availability and type filters.</p>
      <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Clear Filters</a>
    </div>
  @endif
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const ui = window.RentNestAdminUI;

    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.js-view-property');
      if (!btn) return;
      const prop = JSON.parse(btn.getAttribute('data-property'));
      const badgeCls = prop.status === 'Available' ? 'badge-available' : 'badge-rented';
      const amenitiesHtml = (prop.amenities && prop.amenities.length)
        ? '<div class="chip-list">' + prop.amenities.map(a => '<span class="chip">' + ui.escapeHtml(a) + '</span>').join('') + '</div>'
        : '<span class="text-muted">None listed</span>';

      ui.openModal({
        title: prop.name,
        bodyHtml: `
          <img src="${ui.escapeHtml(prop.image)}" alt="${ui.escapeHtml(prop.name)}" class="modal-prop-hero" />
          <div class="detail-grid">
            <div class="detail-card">
              <div class="detail-item-label">Availability</div>
              <div class="detail-item-value"><span class="badge ${badgeCls}">${ui.escapeHtml(prop.status)}</span></div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Property Type</div>
              <div class="detail-item-value">${ui.escapeHtml(prop.type)} (${prop.type === 'Shops' ? `${prop.bathrooms} Bath` : `${prop.bedrooms} Bed / ${prop.bathrooms} Bath`})</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Monthly Rent</div>
              <div class="detail-item-value">₹${ui.escapeHtml(prop.monthly_rent)}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Security Deposit</div>
              <div class="detail-item-value">₹${ui.escapeHtml(prop.security_deposit)}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Location</div>
              <div class="detail-item-value">${ui.escapeHtml(prop.location)}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Current Tenant</div>
              <div class="detail-item-value">${prop.tenant_name ? ui.escapeHtml(prop.tenant_name) : 'Unoccupied'}</div>
            </div>
            <div class="detail-card full">
              <div class="detail-item-label">Full Address</div>
              <div class="detail-item-value">${ui.escapeHtml(prop.address)}</div>
            </div>
            <div class="detail-card full">
              <div class="detail-item-label">Description</div>
              <div class="detail-item-value" style="font-weight:400; color:var(--text-secondary);">${ui.escapeHtml(prop.description)}</div>
            </div>
            <div class="detail-card full">
              <div class="detail-item-label">Amenities</div>
              ${amenitiesHtml}
            </div>
          </div>
        `,
        footerHtml: `
          <button type="button" class="btn btn-secondary" id="closePropModalBtn">Close</button>
          <a href="${ui.escapeHtml(prop.edit_url)}" class="btn btn-primary">Edit Property</a>
        `
      });

      document.getElementById('closePropModalBtn').addEventListener('click', ui.closeModal);
    });

    document.addEventListener('submit', function (e) {
      const form = e.target.closest('.js-delete-property-form');
      if (!form) return;
      e.preventDefault();
      const name = form.dataset.name;
      const tenant = form.dataset.tenant;
      const extraNote = tenant
        ? ` This property is currently assigned to ${tenant}, who will be marked as Vacated.`
        : '';

      ui.openModal({
        title: 'Delete Property?',
        small: true,
        bodyHtml: `<p style="color:var(--text-secondary);font-size:0.94rem;">Are you sure you want to delete "${ui.escapeHtml(name)}"?${ui.escapeHtml(extraNote)}</p>`,
        footerHtml: `
          <button type="button" class="btn btn-secondary" id="cancelDelBtn">Cancel</button>
          <button type="button" class="btn btn-danger" id="confirmDelBtn">Delete Property</button>
        `
      });
      document.getElementById('cancelDelBtn').addEventListener('click', ui.closeModal);
      document.getElementById('confirmDelBtn').addEventListener('click', function () {
        form.submit();
      });
    });
  });
</script>
@endpush
