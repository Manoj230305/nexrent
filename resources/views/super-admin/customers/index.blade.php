@extends('layouts.super-admin')

@section('title', 'Customer Management — NexGenDev Super Admin')
@section('page', 'customers')
@section('page_title', 'Customer Management')
@section('breadcrumb', 'NexGenDev / Super Admin / Customers')

@section('content')
<div class="page-header">
  <div>
    <h2>Registered Customers</h2>
    <p>View platform renters, monitor booking activity, and manage account status when necessary.</p>
  </div>
</div>

<section class="kpi-grid kpi-grid-4">
  <div class="kpi-card"><div class="kpi-card-top"><span class="kpi-label">Total Customers</span></div><div class="kpi-value">{{ $counts['total'] }}</div><div class="kpi-meta">Registered accounts</div></div>
  <div class="kpi-card"><div class="kpi-card-top"><span class="kpi-label">Active Customers</span></div><div class="kpi-value">{{ $counts['active'] }}</div><div class="kpi-meta">Can submit bookings</div></div>
  <div class="kpi-card"><div class="kpi-card-top"><span class="kpi-label">Deactivated</span></div><div class="kpi-value">{{ $counts['inactive'] }}</div><div class="kpi-meta">Blocked from booking</div></div>
  <div class="kpi-card"><div class="kpi-card-top"><span class="kpi-label">Total Bookings</span></div><div class="kpi-value">{{ $counts['bookings'] }}</div><div class="kpi-meta">Submitted platform-wide</div></div>
</section>

<section class="card">
  <form method="GET" action="{{ route('super-admin.customers.index') }}" class="toolbar">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search by customer name, email, or mobile..." />
    </div>
    <div class="filter-group">
      <select name="status" class="filter-select" onchange="this.form.submit()">
        <option value="All" @selected($filters['status'] === 'All')>All Accounts ({{ $counts['total'] }})</option>
        <option value="active" @selected($filters['status'] === 'active')>Active</option>
        <option value="inactive" @selected($filters['status'] === 'inactive')>Deactivated</option>
      </select>
      @if($filters['q'] !== '' || $filters['status'] !== 'All')
        <a href="{{ route('super-admin.customers.index') }}" class="btn btn-secondary btn-sm">Clear</a>
      @endif
    </div>
  </form>

  @if($customers->isNotEmpty())
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Customer</th>
            <th>Mobile</th>
            <th>Bookings</th>
            <th>Joined</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($customers as $cust)
            <tr>
              <td>
                <span class="cell-title">{{ $cust->name }}</span>
                <span class="cell-sub">{{ $cust->email }}</span>
              </td>
              <td>{{ $cust->mobile ?: '—' }}</td>
              <td>{{ $cust->booking_requests_count }} request(s)</td>
              <td>{{ $cust->created_at?->format('d M Y') }}</td>
              <td>
                <span class="badge {{ $cust->is_active ? 'badge-active' : 'badge-overdue' }}">
                  {{ $cust->is_active ? 'Active' : 'Deactivated' }}
                </span>
              </td>
              <td>
                <div class="table-actions">
                  <a href="{{ route('super-admin.customers.show', $cust) }}" class="btn btn-secondary btn-sm">Activity</a>
                  <form method="POST" action="{{ route('super-admin.customers.toggle-status', $cust) }}" style="display:inline;">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-secondary btn-sm">{{ $cust->is_active ? 'Deactivate' : 'Activate' }}</button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $customers->links('partials.pagination') }}
  @else
    <div class="empty-state">
      <h3>No customers found</h3>
      <p>Customer accounts will appear here after registration.</p>
    </div>
  @endif
</section>
@endsection
