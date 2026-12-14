@extends('layouts.super-admin')

@section('title', 'Booking Oversight — NexGenDev Super Admin')
@section('page', 'bookings')
@section('page_title', 'Booking Oversight')
@section('breadcrumb', 'NexGenDev / Super Admin / Bookings')

@section('content')
<div class="page-header">
  <div>
    <h2>Platform Booking Requests</h2>
    <p>Monitor booking requests across all properties and verify accurate routing to each property owner.</p>
  </div>
</div>

<section class="kpi-grid kpi-grid-4">
  <div class="kpi-card"><div class="kpi-card-top"><span class="kpi-label">Total Bookings</span></div><div class="kpi-value">{{ $counts['total'] }}</div><div class="kpi-meta">Platform-wide</div></div>
  <div class="kpi-card"><div class="kpi-card-top"><span class="kpi-label">Pending</span></div><div class="kpi-value">{{ $counts['pending'] }}</div><div class="kpi-meta">Awaiting owner review</div></div>
  <div class="kpi-card"><div class="kpi-card-top"><span class="kpi-label">Approved</span></div><div class="kpi-value">{{ $counts['approved'] }}</div><div class="kpi-meta">Accepted by owners</div></div>
  <div class="kpi-card"><div class="kpi-card-top"><span class="kpi-label">Rejected</span></div><div class="kpi-value">{{ $counts['rejected'] }}</div><div class="kpi-meta">Declined by owners</div></div>
</section>

<section class="card">
  <form method="GET" action="{{ route('super-admin.bookings.index') }}" class="toolbar">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search by reference, customer, mobile, or property..." />
    </div>
    <div class="filter-group">
      <select name="owner_id" class="filter-select" onchange="this.form.submit()">
        <option value="All">All Owners</option>
        @foreach($owners as $own)
          <option value="{{ $own->id }}" @selected($filters['owner_id'] === (string) $own->id)>
            {{ $own->ownerProfile?->business_name ?? $own->name }}
          </option>
        @endforeach
      </select>
      <select name="status" class="filter-select" onchange="this.form.submit()">
        <option value="All" @selected($filters['status'] === 'All')>All Statuses</option>
        <option value="Pending" @selected($filters['status'] === 'Pending')>Pending</option>
        <option value="Approved" @selected($filters['status'] === 'Approved')>Approved</option>
        <option value="Rejected" @selected($filters['status'] === 'Rejected')>Rejected</option>
      </select>
      @if($filters['q'] !== '' || $filters['owner_id'] !== 'All' || $filters['status'] !== 'All')
        <a href="{{ route('super-admin.bookings.index') }}" class="btn btn-secondary btn-sm">Clear</a>
      @endif
    </div>
  </form>

  @if($bookings->isNotEmpty())
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Reference</th>
            <th>Customer</th>
            <th>Property</th>
            <th>Property Owner</th>
            <th>Move-in &amp; Duration</th>
            <th>Status</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody>
          @foreach($bookings as $bk)
            @php
              $badgeClass = match($bk->status) {
                'Approved' => 'badge-paid',
                'Rejected' => 'badge-overdue',
                default => 'badge-pending',
              };
              $payload = [
                'reference_no' => $bk->reference_no,
                'customer_name' => $bk->customer_name,
                'email' => $bk->email,
                'mobile' => $bk->mobile,
                'property_name' => $bk->property?->name ?? 'Property removed',
                'property_location' => $bk->property?->location ?? '',
                'owner_name' => $bk->owner?->ownerProfile?->business_name ?? $bk->owner?->name ?? 'Owner',
                'move_in_date' => $bk->move_in_date?->format('d M Y'),
                'rental_duration' => $bk->rental_duration,
                'message' => $bk->message,
                'admin_notes' => $bk->admin_notes,
                'status' => $bk->status,
                'submitted_at' => $bk->created_at?->format('d M Y, h:i A'),
              ];
            @endphp
            <tr>
              <td>
                <span class="cell-title">{{ $bk->reference_no }}</span>
                <span class="cell-sub">{{ $bk->created_at?->format('d M Y') }}</span>
              </td>
              <td>
                <span class="cell-title">{{ $bk->customer_name }}</span>
                <span class="cell-sub">{{ $bk->email }} · {{ $bk->mobile }}</span>
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $bk->property?->name ?? 'Property' }}</span>
                <span class="cell-sub">{{ $bk->property?->location }}</span>
              </td>
              <td>
                @if($bk->owner)
                  <a href="{{ route('super-admin.owners.show', $bk->owner) }}" class="cell-title" style="color:var(--primary);">
                    {{ $bk->owner->ownerProfile?->business_name ?? $bk->owner->name }}
                  </a>
                  <span class="cell-sub">{{ $bk->owner->name }}</span>
                @else
                  <span class="cell-sub">—</span>
                @endif
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $bk->move_in_date?->format('d M Y') }}</span>
                <span class="cell-sub">{{ $bk->rental_duration }}</span>
              </td>
              <td><span class="badge {{ $badgeClass }}">{{ $bk->status }}</span></td>
              <td>
                <button type="button" class="btn-icon js-view-sa-booking" title="View booking details" data-booking='@json($payload)'>
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $bookings->links('partials.pagination') }}
  @else
    <div class="empty-state">
      <h3>No booking requests found</h3>
      <p>Customer bookings across owners will appear here.</p>
    </div>
  @endif
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const ui = window.RentNestAdminUI;
    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.js-view-sa-booking');
      if (!btn) return;
      const b = JSON.parse(btn.getAttribute('data-booking'));
      ui.openModal({
        title: 'Booking ' + b.reference_no,
        bodyHtml: `
          <div class="detail-grid">
            <div class="detail-card"><div class="detail-item-label">Applicant</div><div class="detail-item-value">${ui.escapeHtml(b.customer_name)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Status</div><div class="detail-item-value">${ui.escapeHtml(b.status)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Email</div><div class="detail-item-value">${ui.escapeHtml(b.email)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Mobile</div><div class="detail-item-value">${ui.escapeHtml(b.mobile)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Property</div><div class="detail-item-value">${ui.escapeHtml(b.property_name)} (${ui.escapeHtml(b.property_location)})</div></div>
            <div class="detail-card"><div class="detail-item-label">Assigned Owner</div><div class="detail-item-value">${ui.escapeHtml(b.owner_name)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Move-in &amp; Duration</div><div class="detail-item-value">${ui.escapeHtml(b.move_in_date)} · ${ui.escapeHtml(b.rental_duration)}</div></div>
            <div class="detail-card"><div class="detail-item-label">Submitted</div><div class="detail-item-value">${ui.escapeHtml(b.submitted_at)}</div></div>
            <div class="detail-card full"><div class="detail-item-label">Customer Message</div><div class="detail-item-value" style="font-weight:400;color:var(--text-secondary);">${b.message ? ui.escapeHtml(b.message) : 'No message provided.'}</div></div>
            ${b.admin_notes ? `<div class="detail-card full"><div class="detail-item-label">Owner Review Notes</div><div class="detail-item-value" style="font-weight:400;color:var(--text-secondary);">${ui.escapeHtml(b.admin_notes)}</div></div>` : ''}
          </div>
        `,
        footerHtml: `<button type="button" class="btn btn-secondary" id="closeSaBookingModal">Close</button>`
      });
      document.getElementById('closeSaBookingModal').addEventListener('click', ui.closeModal);
    });
  });
</script>
@endpush
