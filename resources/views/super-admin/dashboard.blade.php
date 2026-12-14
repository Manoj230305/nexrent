@extends('layouts.super-admin')

@section('title', 'Platform Dashboard — NexGenDev Super Admin')
@section('page', 'dashboard')
@section('page_title', 'Platform Overview')
@section('breadcrumb', 'NexGenDev / Super Admin / Dashboard')

@section('content')
<div class="page-header">
  <div>
    <h2>NexRent Platform Governance</h2>
    <p>Monitor registered property owners, marketplace inventory, customer accounts, and booking activity.</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('super-admin.settings.index') }}" class="btn btn-secondary">Platform Settings</a>
    <a href="{{ route('super-admin.reports.index') }}" class="btn btn-secondary">View Reports</a>
    <a href="{{ route('super-admin.owners.create') }}" class="btn btn-primary">+ Add Property Owner</a>
  </div>
</div>

<!-- Uniform 4-Column Executive KPI Strip -->
<section class="kpi-grid kpi-grid-4" aria-label="Platform summary metrics">
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Marketplace Live</span>
      <span class="kpi-tag">{{ $stats['livePct'] }}% Live</span>
    </div>
    <div class="kpi-value">
      {{ $stats['availableProperties'] }} <span class="sa-kpi-denom">/ {{ $stats['totalProperties'] }}</span>
    </div>
    <div class="sa-progress-track" aria-hidden="true">
      <div class="sa-progress-fill" style="width: {{ $stats['livePct'] }}%;"></div>
    </div>
    <div class="kpi-meta">{{ $stats['rentedProperties'] }} leased · {{ $stats['pendingListings'] }} pending review</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Property Owners</span>
      <span class="kpi-tag {{ $stats['pendingOwners'] > 0 ? 'warn' : '' }}">
        {{ $stats['pendingOwners'] > 0 ? $stats['pendingOwners'] . ' Pending' : 'Verified' }}
      </span>
    </div>
    <div class="kpi-value">{{ $stats['totalOwners'] }}</div>
    <div class="kpi-meta">{{ $stats['approvedOwners'] }} active · {{ $stats['suspendedOwners'] }} suspended</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Customer Accounts</span>
      <span class="kpi-tag">User Portal</span>
    </div>
    <div class="kpi-value">{{ $stats['totalCustomers'] }}</div>
    <div class="kpi-meta">{{ $stats['activeCustomers'] }} active renter account(s)</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Booking Inquiries</span>
      <span class="kpi-tag {{ $stats['pendingBookings'] > 0 ? 'warn' : '' }}">
        {{ $stats['pendingBookings'] > 0 ? $stats['pendingBookings'] . ' Pending' : 'Cleared' }}
      </span>
    </div>
    <div class="kpi-value">{{ $stats['totalBookings'] }}</div>
    <div class="kpi-meta">{{ $stats['approvedBookings'] }} approved · {{ $stats['pendingBookings'] }} awaiting owner</div>
  </div>
</section>

<!-- Analytical Chart + Governance Action Queue -->
<section class="dashboard-grid">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Platform Booking Activity</h3>
        <p class="card-subtitle">Total vs approved booking requests across the last 6 months</p>
      </div>
      <div class="chart-legend">
        <span class="legend-item">
          <span class="legend-swatch" style="background:#cbd5e1;"></span>
          Total Requests
        </span>
        <span class="legend-item">
          <span class="legend-swatch" style="background:#2563eb;"></span>
          Approved
        </span>
      </div>
    </div>
    <div class="card-body">
      @php
        $maxVal = max(4, collect($bookingSeries)->max('total'));
        $chartW = 540;
        $chartH = 210;
        $padL = 36;
        $padR = 16;
        $padT = 18;
        $padB = 34;
        $plotW = $chartW - $padL - $padR;
        $plotH = $chartH - $padT - $padB;
        $slotW = $plotW / max(1, count($bookingSeries));
      @endphp
      <div class="svg-chart-wrap" aria-label="Platform booking activity chart">
        <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" style="width:100%;height:auto;display:block;" role="img">
          @for($g = 0; $g <= 4; $g++)
            @php
              $gy = $padT + ($plotH * $g / 4);
              $gVal = (int) round($maxVal * (4 - $g) / 4);
            @endphp
            <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $chartW - $padR }}" y2="{{ $gy }}" stroke="#eef2f7" stroke-width="1" />
            <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#94a3b8">{{ $gVal }}</text>
          @endfor

          @foreach($bookingSeries as $idx => $pt)
            @php
              $cx = $padL + ($idx * $slotW) + ($slotW / 2);
              $barW = 16;
              $totH = $maxVal > 0 ? ($pt['total'] / $maxVal) * $plotH : 0;
              $appH = $maxVal > 0 ? ($pt['approved'] / $maxVal) * $plotH : 0;
              $totY = $padT + ($plotH - $totH);
              $appY = $padT + ($plotH - $appH);
            @endphp
            <rect x="{{ $cx - $barW - 2 }}" y="{{ $totY }}" width="{{ $barW }}" height="{{ max(2, $totH) }}" rx="4" fill="#cbd5e1">
              <title>{{ $pt['fullLabel'] }}: {{ $pt['total'] }} total</title>
            </rect>
            <rect x="{{ $cx + 2 }}" y="{{ $appY }}" width="{{ $barW }}" height="{{ max(2, $appH) }}" rx="4" fill="#2563eb">
              <title>{{ $pt['fullLabel'] }}: {{ $pt['approved'] }} approved</title>
            </rect>
            <text x="{{ $cx }}" y="{{ $chartH - 10 }}" text-anchor="middle" font-size="11.5" font-weight="600" fill="#64748b">{{ $pt['label'] }}</text>
          @endforeach
        </svg>
      </div>

      <div class="sa-card-stats-strip">
        <div class="sa-strip-item">
          <span class="sa-strip-label">Approval Rate</span>
          <span class="sa-strip-val">{{ $stats['approvalRatePct'] }}%</span>
        </div>
        <div class="sa-strip-item">
          <span class="sa-strip-label">Active Owners</span>
          <span class="sa-strip-val">{{ $stats['approvedOwners'] }} / {{ $stats['totalOwners'] }}</span>
        </div>
        <div class="sa-strip-item">
          <span class="sa-strip-label">Leased Portfolio</span>
          <span class="sa-strip-val">{{ $stats['rentedProperties'] }} Units</span>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Approval Queue</h3>
        <p class="card-subtitle">Pending owners ({{ $stats['pendingOwners'] }}) &amp; listings ({{ $stats['pendingListings'] }})</p>
      </div>
      <a href="{{ route('super-admin.owners.index', ['approval' => 'pending']) }}" class="btn btn-secondary btn-sm">Review All</a>
    </div>
    <div class="card-body">
      <div class="activity-list">
        @foreach($recentPendingOwners as $profile)
          <div class="activity-item" style="justify-content:space-between;align-items:center;">
            <div style="display:flex;align-items:flex-start;gap:12px;min-width:0;">
              <div class="activity-icon amber">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
              </div>
              <div style="min-width:0;">
                <div class="activity-text">
                  <a href="{{ route('super-admin.owners.show', $profile->user_id) }}" style="color:var(--text-primary);font-weight:600;text-decoration:none;">
                    {{ $profile->business_name }}
                  </a>
                </div>
                <div class="activity-time">Owner · {{ $profile->city ?: $profile->owner_name }}</div>
              </div>
            </div>
            <form method="POST" action="{{ route('super-admin.owners.approve', $profile->user_id) }}" style="flex-shrink:0;">
              @csrf
              @method('PATCH')
              <button type="submit" class="btn btn-primary btn-sm">Approve</button>
            </form>
          </div>
        @endforeach

        @foreach($pendingListings as $prop)
          <div class="activity-item" style="justify-content:space-between;align-items:center;">
            <div style="display:flex;align-items:flex-start;gap:12px;min-width:0;">
              <div class="activity-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg>
              </div>
              <div style="min-width:0;">
                <div class="activity-text">
                  <a href="{{ route('super-admin.properties.show', $prop) }}" style="color:var(--text-primary);font-weight:600;text-decoration:none;">
                    {{ $prop->name }}
                  </a>
                </div>
                <div class="activity-time">Listing · {{ $prop->location }}</div>
              </div>
            </div>
            <form method="POST" action="{{ route('super-admin.properties.approve', $prop) }}" style="flex-shrink:0;">
              @csrf
              @method('PATCH')
              <button type="submit" class="btn btn-primary btn-sm">Approve</button>
            </form>
          </div>
        @endforeach

        @if($recentPendingOwners->isEmpty() && $pendingListings->isEmpty())
          <div class="activity-item">
            <div class="activity-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <div>
              <div class="activity-text">All caught up! No pending owner registrations or property listings right now.</div>
              <div class="activity-time">Platform moderation queue is clear</div>
            </div>
          </div>
        @endif
      </div>
    </div>
    <div class="sa-queue-footer">
      <div class="sa-queue-footer-links">
        <a href="{{ route('super-admin.owners.index') }}" class="sa-queue-link">Owners ({{ $stats['totalOwners'] }})</a>
        <a href="{{ route('super-admin.properties.index') }}" class="sa-queue-link">Properties ({{ $stats['totalProperties'] }})</a>
        <a href="{{ route('super-admin.bookings.index') }}" class="sa-queue-link">Bookings ({{ $stats['totalBookings'] }})</a>
      </div>
    </div>
  </div>
</section>

<!-- Full-Width Top Owners Table -->
<section class="card" style="margin-bottom:22px;">
  <div class="card-header">
    <div>
      <h3 class="card-title">Top Owners by Portfolio</h3>
      <p class="card-subtitle">Active property distribution, occupancy, and booking volume per owner</p>
    </div>
    <a href="{{ route('super-admin.owners.index') }}" class="btn btn-secondary btn-sm">All Owners</a>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Owner / Business</th>
          <th>City</th>
          <th>Units (Open / Rented)</th>
          <th>Active Tenants</th>
          <th>Bookings</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($topOwners as $own)
          @php
            $prof = $own->ownerProfile;
            $isSusp = ($prof?->account_status === 'suspended' || ! $own->is_active);
            $approval = $prof?->approval_status ?? 'approved';
            $statusBadge = $isSusp
                ? 'badge-overdue'
                : ($approval === 'approved' ? 'badge-paid' : 'badge-pending');
            $statusText = $isSusp ? 'Suspended' : ucfirst($approval);
          @endphp
          <tr>
            <td>
              <a href="{{ route('super-admin.owners.show', $own) }}" class="cell-title" style="color:var(--primary);">
                {{ $prof?->business_name ?? $own->name }}
              </a>
              <span class="cell-sub">{{ $own->name }}</span>
            </td>
            <td>{{ $prof?->city ?: '—' }}</td>
            <td>
              <span class="cell-title">{{ $own->properties_count }} total</span>
              <span class="cell-sub">{{ $own->available_count }} available · {{ $own->rented_count }} rented</span>
            </td>
            <td>{{ $own->active_tenants_count }}</td>
            <td>{{ $own->owner_booking_requests_count }}</td>
            <td><span class="badge {{ $statusBadge }}">{{ $statusText }}</span></td>
            <td>
              <a href="{{ route('super-admin.owners.show', $own) }}" class="btn btn-secondary btn-sm">Inspect</a>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="text-muted" style="text-align:center;padding:24px;">No owners registered yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>

<!-- Full-Width Recent Platform Bookings -->
<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Recent Platform Bookings</h3>
      <p class="card-subtitle">Latest customer rental inquiries routed to individual property owners</p>
    </div>
    <a href="{{ route('super-admin.bookings.index') }}" class="btn btn-secondary btn-sm">Open Booking Oversight</a>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Reference</th>
          <th>Customer</th>
          <th>Property</th>
          <th>Assigned Owner</th>
          <th>Move-in Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        @forelse($recentBookings as $bk)
          @php
            $badgeClass = match($bk->status) {
              'Approved' => 'badge-paid',
              'Rejected' => 'badge-overdue',
              default => 'badge-pending',
            };
          @endphp
          <tr>
            <td><span class="cell-title">{{ $bk->reference_no }}</span></td>
            <td>
              <span class="cell-title">{{ $bk->customer_name }}</span>
              <span class="cell-sub">{{ $bk->email }}</span>
            </td>
            <td>
              <span class="cell-title" style="font-weight:500;">{{ $bk->property?->name ?? 'Property' }}</span>
              <span class="cell-sub">{{ $bk->property?->location }}</span>
            </td>
            <td>{{ $bk->owner?->ownerProfile?->business_name ?? $bk->owner?->name ?? 'Owner' }}</td>
            <td>{{ $bk->move_in_date?->format('d M Y') }}</td>
            <td><span class="badge {{ $badgeClass }}">{{ $bk->status }}</span></td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-muted" style="text-align:center;padding:24px;">No booking requests submitted yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
