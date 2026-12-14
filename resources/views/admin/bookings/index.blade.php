@extends('layouts.admin')

@section('title', 'Booking Requests — NexRent Admin Portal')
@section('page', 'bookings')
@section('page_title', 'Booking Requests')
@section('breadcrumb', 'NexRent / Booking Requests')

@section('content')
<div class="page-header">
  <div>
    <h2>Booking Requests</h2>
    <p>Review customer rental applications and approve or reject requests.</p>
  </div>
</div>

<section class="kpi-grid kpi-grid-4" aria-label="Booking request counts">
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Total Requests</span>
    </div>
    <div class="kpi-value">{{ $counts['total'] }}</div>
    <div class="kpi-meta">All customer submissions</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Pending Review</span>
      <span class="kpi-tag warn">Action</span>
    </div>
    <div class="kpi-value">{{ $counts['pending'] }}</div>
    <div class="kpi-meta">Awaiting owner decision</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Approved</span>
      <span class="kpi-tag">Approved</span>
    </div>
    <div class="kpi-value">{{ $counts['approved'] }}</div>
    <div class="kpi-meta">Ready for lease onboarding</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Rejected</span>
    </div>
    <div class="kpi-value">{{ $counts['rejected'] }}</div>
    <div class="kpi-meta">Declined applications</div>
  </div>
</section>

<section class="card">
  <form method="GET" action="{{ route('admin.bookings.index') }}" class="toolbar">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8" />
        <line x1="21" y1="21" x2="16.65" y2="16.65" />
      </svg>
      <input
        type="search"
        name="q"
        value="{{ $filters['q'] }}"
        placeholder="Search by reference, customer name, email, or property..."
        aria-label="Search booking requests"
      />
    </div>

    <div class="filter-group">
      <select name="status" class="filter-select" aria-label="Filter by request status" onchange="this.form.submit()">
        <option value="All" @selected($filters['status'] === 'All')>All Statuses</option>
        <option value="Pending" @selected($filters['status'] === 'Pending')>Pending</option>
        <option value="Approved" @selected($filters['status'] === 'Approved')>Approved</option>
        <option value="Rejected" @selected($filters['status'] === 'Rejected')>Rejected</option>
      </select>

      @if($filters['q'] !== '' || $filters['status'] !== 'All')
        <a href="{{ route('admin.bookings.index') }}" class="btn btn-secondary btn-sm">Clear</a>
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
            <th>Requested Property</th>
            <th>Move-in &amp; Duration</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($bookings as $booking)
            @php
              $badgeClass = match($booking->status) {
                'Approved' => 'badge-paid',
                'Rejected' => 'badge-overdue',
                default => 'badge-pending',
              };
              $payload = [
                'reference_no' => $booking->reference_no,
                'customer_name' => $booking->customer_name,
                'email' => $booking->email,
                'mobile' => $booking->mobile,
                'property_name' => $booking->property?->name ?? 'Property removed',
                'property_location' => $booking->property?->location ?? '',
                'move_in_date' => $booking->move_in_date?->format('d M Y'),
                'rental_duration' => $booking->rental_duration,
                'message' => $booking->message,
                'status' => $booking->status,
                'submitted_at' => $booking->created_at?->format('d M Y, h:i A'),
              ];
            @endphp
            <tr>
              <td>
                <span class="cell-title">{{ $booking->reference_no }}</span>
                <span class="cell-sub">{{ $booking->created_at?->format('d M Y') }}</span>
              </td>
              <td>
                <span class="cell-title">{{ $booking->customer_name }}</span>
                <span class="cell-sub">{{ $booking->email }} · {{ $booking->mobile }}</span>
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $booking->property?->name ?? 'Property' }}</span>
                <span class="cell-sub">{{ $booking->property?->location }} (₹{{ number_format($booking->property?->monthly_rent ?? 0, 0) }}/mo)</span>
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $booking->move_in_date?->format('d M Y') }}</span>
                <span class="cell-sub">{{ $booking->rental_duration }}</span>
              </td>
              <td><span class="badge {{ $badgeClass }}">{{ $booking->status }}</span></td>
              <td>
                <div class="table-actions">
                  <button
                    type="button"
                    class="btn-icon js-view-booking"
                    title="View request details"
                    data-booking='@json($payload)'
                  >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  </button>

                  @if($booking->status === 'Pending')
                    <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('admin.bookings.reject', $booking) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-secondary btn-sm">Reject</button>
                    </form>
                  @elseif($booking->status === 'Approved' && Route::has('admin.tenants.create') && $booking->property?->isAvailable() && ! $booking->tenant)
                    <a href="{{ route('admin.tenants.create', ['booking_id' => $booking->id]) }}" class="btn btn-soft btn-sm">+ Assign Tenant</a>
                  @endif
                </div>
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
      <p>Customer rental requests submitted from the User Portal will appear here.</p>
    </div>
  @endif
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const ui = window.RentNestAdminUI;
    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.js-view-booking');
      if (!btn) return;
      const b = JSON.parse(btn.getAttribute('data-booking'));
      ui.openModal({
        title: 'Booking Request ' + b.reference_no,
        bodyHtml: `
          <div class="detail-grid">
            <div class="detail-card">
              <div class="detail-item-label">Applicant</div>
              <div class="detail-item-value">${ui.escapeHtml(b.customer_name)}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Status</div>
              <div class="detail-item-value">${ui.escapeHtml(b.status)}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Email</div>
              <div class="detail-item-value">${ui.escapeHtml(b.email)}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Mobile</div>
              <div class="detail-item-value">${ui.escapeHtml(b.mobile)}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Requested Property</div>
              <div class="detail-item-value">${ui.escapeHtml(b.property_name)}</div>
            </div>
            <div class="detail-card">
              <div class="detail-item-label">Move-in &amp; Duration</div>
              <div class="detail-item-value">${ui.escapeHtml(b.move_in_date)} · ${ui.escapeHtml(b.rental_duration)}</div>
            </div>
            <div class="detail-card full">
              <div class="detail-item-label">Customer Message</div>
              <div class="detail-item-value" style="font-weight:400;color:var(--text-secondary);">${b.message ? ui.escapeHtml(b.message) : 'No message provided.'}</div>
            </div>
          </div>
        `,
        footerHtml: `<button type="button" class="btn btn-secondary" id="closeBookingModal">Close</button>`
      });
      document.getElementById('closeBookingModal').addEventListener('click', ui.closeModal);
    });
  });
</script>
@endpush
