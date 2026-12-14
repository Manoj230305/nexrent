@extends('layouts.admin')

@section('title', 'Tenant Management — NexRent Admin Portal')
@section('page', 'tenants')
@section('page_title', 'Tenant Management')
@section('breadcrumb', 'NexRent / Tenant Management')

@section('content')
<div class="page-header">
  <div>
    <h2>Tenants</h2>
    <p id="tenantsCountLabel">Showing {{ $tenants->count() }} of {{ $totalCount }} tenants</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('admin.tenants.create') }}" class="btn btn-primary">+ Add Tenant</a>
  </div>
</div>

<section class="card">
  <form method="GET" action="{{ route('admin.tenants.index') }}" class="toolbar">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8" />
        <line x1="21" y1="21" x2="16.65" y2="16.65" />
      </svg>
      <input
        type="search"
        name="q"
        value="{{ $filters['q'] }}"
        placeholder="Search by tenant name, mobile, email, or property..."
        aria-label="Search tenants"
      />
    </div>

    <div class="filter-group">
      <select name="status" class="filter-select" aria-label="Filter by tenant status" onchange="this.form.submit()">
        <option value="All" @selected($filters['status'] === 'All')>All Statuses</option>
        <option value="Active" @selected($filters['status'] === 'Active')>Active</option>
        <option value="Vacated" @selected($filters['status'] === 'Vacated')>Vacated</option>
      </select>

      @if($filters['q'] !== '' || $filters['status'] !== 'All')
        <a href="{{ route('admin.tenants.index') }}" class="btn btn-secondary btn-sm">Clear</a>
      @endif
    </div>
  </form>

  @if($tenants->isNotEmpty())
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Tenant</th>
            <th>Assigned Property</th>
            <th>Mobile Number</th>
            <th>Monthly Rent</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($tenants as $tenant)
            @php
              $parts = preg_split('/\s+/', trim($tenant->name));
              $initials = count($parts) === 1
                  ? strtoupper(substr($parts[0], 0, 2))
                  : strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
              $payload = [
                'name' => $tenant->name,
                'initials' => $initials,
                'email' => $tenant->email,
                'mobile' => $tenant->mobile,
                'address' => $tenant->address ?: '—',
                'property_name' => $tenant->property?->name ?? 'Unassigned',
                'property_location' => $tenant->property?->location ?? '—',
                'monthly_rent' => number_format($tenant->monthly_rent, 0),
                'security_deposit' => number_format($tenant->security_deposit, 0),
                'start_date' => $tenant->start_date?->format('d M Y') ?? '—',
                'end_date' => $tenant->end_date?->format('d M Y') ?? '—',
                'status' => $tenant->status,
                'edit_url' => route('admin.tenants.edit', $tenant),
              ];
            @endphp
            <tr>
              <td>
                <div class="cell-primary">
                  <span class="avatar-circle">{{ $initials }}</span>
                  <div>
                    <span class="cell-title">{{ $tenant->name }}</span>
                    @if($tenant->email)
                      <span class="cell-sub">{{ $tenant->email }}</span>
                    @endif
                  </div>
                </div>
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $tenant->property?->name ?? 'Unassigned' }}</span>
                <span class="cell-sub">{{ $tenant->property?->location ?? 'Property removed' }}</span>
              </td>
              <td>{{ $tenant->mobile ?: '—' }}</td>
              <td>
                <span class="cell-title">₹{{ number_format($tenant->monthly_rent, 0) }}</span>
                <span class="cell-sub">{{ $tenant->end_date ? 'Ends ' . $tenant->end_date->format('d M Y') : ($tenant->start_date ? 'Since ' . $tenant->start_date->format('d M Y') : 'Ongoing') }}</span>
              </td>
              <td>
                <span class="badge {{ $tenant->status === 'Active' ? 'badge-active' : 'badge-vacated' }}">
                  {{ $tenant->status }}
                </span>
              </td>
              <td>
                <div class="table-actions">
                  <button
                    type="button"
                    class="btn-icon js-view-tenant"
                    title="View tenant"
                    aria-label="View {{ $tenant->name }}"
                    data-tenant='@json($payload)'
                  >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  </button>
                  <a href="{{ route('admin.tenants.edit', $tenant) }}" class="btn-icon" title="Edit tenant" aria-label="Edit {{ $tenant->name }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                  </a>

                  @if($tenant->status === 'Active')
                    <form method="POST" action="{{ route('admin.tenants.end-tenancy', $tenant) }}" class="js-end-tenancy-form" data-name="{{ $tenant->name }}" data-prop="{{ $tenant->property?->name ?? '' }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-secondary btn-sm" title="End tenancy and free property">End Tenancy</button>
                    </form>
                  @endif

                  <form method="POST" action="{{ route('admin.tenants.destroy', $tenant) }}" class="js-delete-tenant-form" data-name="{{ $tenant->name }}" data-prop="{{ $tenant->status === 'Active' ? ($tenant->property?->name ?? '') : '' }}" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-icon danger" title="Remove tenant" aria-label="Remove {{ $tenant->name }}">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $tenants->links('partials.pagination') }}
  @else
    <div class="empty-state">
      <div class="empty-state-icon">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
          <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
          <circle cx="9" cy="7" r="4" />
        </svg>
      </div>
      <h3>No matching tenants found</h3>
      <p>Adjust your search query or clear the status filter to view your tenants.</p>
      <a href="{{ route('admin.tenants.index') }}" class="btn btn-secondary">Clear Filters</a>
    </div>
  @endif
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const ui = window.RentNestAdminUI;

    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.js-view-tenant');
      if (!btn) return;
      const t = JSON.parse(btn.getAttribute('data-tenant'));
      const badgeCls = t.status === 'Active' ? 'badge-active' : 'badge-vacated';
      ui.openModal({
        title: t.name,
        bodyHtml: `
          <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;padding:12px 0 18px;border-bottom:1px solid #f1f5f9;margin-bottom:18px;">
            <div style="display:flex;align-items:center;gap:14px;">
              <span class="avatar-circle avatar-lg">${ui.escapeHtml(t.initials)}</span>
              <div>
                <div style="font-weight:700;font-size:1.05rem;">${ui.escapeHtml(t.name)}</div>
                <div style="font-size:0.84rem;color:var(--text-muted);">${[t.email, t.mobile].filter(Boolean).map(ui.escapeHtml).join(' · ') || 'No contact info'}</div>
              </div>
            </div>
            <span class="badge ${badgeCls}">${ui.escapeHtml(t.status)}</span>
          </div>
          <div class="detail-grid">
            <div class="detail-card"><div class="detail-item-label">Assigned Property</div><div class="detail-item-value">${ui.escapeHtml(t.property_name)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Property Location</div><div class="detail-item-value">${ui.escapeHtml(t.property_location)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Monthly Rent</div><div class="detail-item-value">₹${ui.escapeHtml(t.monthly_rent)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Security Deposit</div><div class="detail-item-value">₹${ui.escapeHtml(t.security_deposit)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Rental Start Date</div><div class="detail-item-value">${ui.escapeHtml(t.start_date)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Rental End Date</div><div class="detail-item-value">${ui.escapeHtml(t.end_date)}</div></div>
            <div class="detail-card full"><div class="detail-item-label">Permanent Address</div><div class="detail-item-value">${ui.escapeHtml(t.address)}</div></div>
          </div>
        `,
        footerHtml: `
          <button type="button" class="btn btn-secondary" id="closeTenantModalBtn">Close</button>
          <a href="${ui.escapeHtml(t.edit_url)}" class="btn btn-primary">Edit Tenant</a>
        `
      });
      document.getElementById('closeTenantModalBtn').addEventListener('click', ui.closeModal);
    });

    document.addEventListener('submit', function (e) {
      const endForm = e.target.closest('.js-end-tenancy-form');
      if (endForm) {
        e.preventDefault();
        const name = endForm.dataset.name;
        const prop = endForm.dataset.prop;
        ui.openModal({
          title: 'End Tenancy?',
          small: true,
          bodyHtml: `<p style="color:var(--text-secondary);font-size:0.94rem;">Mark ${ui.escapeHtml(name)} as Vacated${prop ? ' and set "' + ui.escapeHtml(prop) + '" back to Available' : ''}?</p>`,
          footerHtml: `
            <button type="button" class="btn btn-secondary" id="cancelEndBtn">Cancel</button>
            <button type="button" class="btn btn-primary" id="confirmEndBtn">End Tenancy</button>
          `
        });
        document.getElementById('cancelEndBtn').addEventListener('click', ui.closeModal);
        document.getElementById('confirmEndBtn').addEventListener('click', () => endForm.submit());
        return;
      }

      const delForm = e.target.closest('.js-delete-tenant-form');
      if (delForm) {
        e.preventDefault();
        const name = delForm.dataset.name;
        const prop = delForm.dataset.prop;
        const note = prop ? ` "${prop}" will automatically become Available again.` : '';
        ui.openModal({
          title: 'Remove Tenant?',
          small: true,
          bodyHtml: `<p style="color:var(--text-secondary);font-size:0.94rem;">Remove ${ui.escapeHtml(name)} from the tenant list?${ui.escapeHtml(note)}</p>`,
          footerHtml: `
            <button type="button" class="btn btn-secondary" id="cancelDelTenant">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmDelTenant">Remove Tenant</button>
          `
        });
        document.getElementById('cancelDelTenant').addEventListener('click', ui.closeModal);
        document.getElementById('confirmDelTenant').addEventListener('click', () => delForm.submit());
      }
    });
  });
</script>
@endpush
