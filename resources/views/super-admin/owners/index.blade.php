@extends('layouts.super-admin')

@section('title', 'Owner Management — NexGenDev Super Admin')
@section('page', 'owners')
@section('page_title', 'Owner Management')
@section('breadcrumb', 'NexGenDev / Super Admin / Owners')

@section('content')
<div class="page-header">
  <div>
    <h2>Registered Property Owners</h2>
    <p>Approve new owner registrations, manage account statuses, and review owner portfolios.</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('super-admin.owners.create') }}" class="btn btn-primary">+ Add Owner</a>
  </div>
</div>

<section class="kpi-grid kpi-grid-4">
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Total Owners</span></div>
    <div class="kpi-value">{{ $counts['total'] }}</div>
    <div class="kpi-meta">Registered accounts</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Approved</span></div>
    <div class="kpi-value">{{ $counts['approved'] }}</div>
    <div class="kpi-meta">Verified owners</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Pending Approval</span>
      <span class="kpi-tag {{ $counts['pending'] > 0 ? 'warn' : '' }}">{{ $counts['pending'] > 0 ? 'Review' : 'Clear' }}</span>
    </div>
    <div class="kpi-value">{{ $counts['pending'] }}</div>
    <div class="kpi-meta">Awaiting decision</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Suspended</span></div>
    <div class="kpi-value">{{ $counts['suspended'] }}</div>
    <div class="kpi-meta">Hidden from User Portal</div>
  </div>
</section>

<section class="card">
  <form method="GET" action="{{ route('super-admin.owners.index') }}" class="toolbar">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search by owner name, business, email, or city..." />
    </div>
    <div class="filter-group">
      <select name="approval" class="filter-select" onchange="this.form.submit()">
        <option value="All" @selected($filters['approval'] === 'All')>All Approvals</option>
        <option value="pending" @selected($filters['approval'] === 'pending')>Pending</option>
        <option value="approved" @selected($filters['approval'] === 'approved')>Approved</option>
        <option value="rejected" @selected($filters['approval'] === 'rejected')>Rejected</option>
      </select>
      <select name="status" class="filter-select" onchange="this.form.submit()">
        <option value="All" @selected($filters['status'] === 'All')>All Account Statuses</option>
        <option value="active" @selected($filters['status'] === 'active')>Active</option>
        <option value="suspended" @selected($filters['status'] === 'suspended')>Suspended</option>
      </select>
      @if($filters['q'] !== '' || $filters['approval'] !== 'All' || $filters['status'] !== 'All')
        <a href="{{ route('super-admin.owners.index') }}" class="btn btn-secondary btn-sm">Clear</a>
      @endif
    </div>
  </form>

  @if($owners->isNotEmpty())
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Owner &amp; Business</th>
            <th>Contact &amp; City</th>
            <th>Portfolio</th>
            <th>Approval</th>
            <th>Account</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($owners as $owner)
            @php
              $prof = $owner->ownerProfile;
              $approval = $prof?->approval_status ?? 'pending';
              $acct = ($prof?->account_status === 'suspended' || ! $owner->is_active) ? 'suspended' : 'active';
              $appClass = match($approval) {
                'approved' => 'badge-paid',
                'rejected' => 'badge-overdue',
                default => 'badge-pending',
              };
            @endphp
            <tr>
              <td>
                <a href="{{ route('super-admin.owners.show', $owner) }}" class="cell-title" style="color:var(--primary);">
                  {{ $prof?->business_name ?? $owner->name }}
                </a>
                <span class="cell-sub">{{ $owner->name }} · {{ $owner->email }}</span>
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $prof?->contact_number ?? $owner->mobile ?? '—' }}</span>
                <span class="cell-sub">{{ $prof?->city ?: '—' }}</span>
              </td>
              <td>
                <span class="cell-title">{{ $owner->properties_count }} properties</span>
                <span class="cell-sub">{{ $owner->active_tenants_count }} active tenants · {{ $owner->owner_booking_requests_count }} bookings</span>
              </td>
              <td><span class="badge {{ $appClass }}">{{ ucfirst($approval) }}</span></td>
              <td>
                <span class="badge {{ $acct === 'active' ? 'badge-active' : 'badge-overdue' }}">{{ ucfirst($acct) }}</span>
              </td>
              <td>
                <div class="table-actions">
                  <a href="{{ route('super-admin.owners.show', $owner) }}" class="btn btn-secondary btn-sm">View</a>
                  <a href="{{ route('super-admin.owners.edit', $owner) }}" class="btn btn-secondary btn-sm">Edit</a>

                  @if($approval === 'pending')
                    <form method="POST" action="{{ route('super-admin.owners.approve', $owner) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                    </form>
                    <button
                      type="button"
                      class="btn btn-secondary btn-sm js-reject-owner-btn"
                      data-action="{{ route('super-admin.owners.reject', $owner) }}"
                      data-name="{{ $prof?->business_name ?? $owner->name }}"
                    >Reject</button>
                  @else
                    <form method="POST" action="{{ route('super-admin.owners.toggle-status', $owner) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-secondary btn-sm">
                        {{ $acct === 'active' ? 'Suspend' : 'Activate' }}
                      </button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $owners->links('partials.pagination') }}
  @else
    <div class="empty-state">
      <h3>No matching owners found</h3>
      <p>Try clearing filters or add a new property owner account.</p>
    </div>
  @endif
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const ui = window.RentNestAdminUI;
    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.js-reject-owner-btn');
      if (!btn) return;
      const actionUrl = btn.dataset.action;
      const ownerName = btn.dataset.name;
      ui.openModal({
        title: 'Reject Owner Registration',
        small: true,
        bodyHtml: `
          <form method="POST" action="${ui.escapeHtml(actionUrl)}" id="rejectOwnerForm">
            <input type="hidden" name="_token" value="{{ csrf_token() }}" />
            <input type="hidden" name="_method" value="PATCH" />
            <p style="font-size:0.88rem;color:var(--text-secondary);margin-bottom:12px;">
              Provide a reason for declining <strong>${ui.escapeHtml(ownerName)}</strong> (shown to the owner on login):
            </p>
            <div class="form-group">
              <textarea name="rejection_reason" class="form-control" rows="3" placeholder="e.g. Incomplete business contact details or unverifiable address."></textarea>
            </div>
          </form>
        `,
        footerHtml: `
          <button type="button" class="btn btn-secondary" id="cancelRejectOwner">Cancel</button>
          <button type="submit" form="rejectOwnerForm" class="btn btn-danger">Confirm Reject</button>
        `
      });
      document.getElementById('cancelRejectOwner').addEventListener('click', ui.closeModal);
    });
  });
</script>
@endpush
