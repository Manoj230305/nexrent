@extends('layouts.super-admin')

@section('title', 'Platform Reports — NexGenDev Super Admin')
@section('page', 'reports')
@section('page_title', 'Platform Reports')
@section('breadcrumb', 'NexGenDev / Super Admin / Reports')

@section('content')
<div class="page-header">
  <div>
    <h2>Platform Activity &amp; Distribution Reports</h2>
    <p>Platform-wide portfolio occupancy, booking trends, property distribution, and owner performance.</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('super-admin.owners.index') }}" class="btn btn-secondary">Manage Owners</a>
    <a href="{{ route('super-admin.properties.index') }}" class="btn btn-primary">Property Oversight</a>
  </div>
</div>

<!-- Top KPI Summary Strip -->
<section class="kpi-grid kpi-grid-4" aria-label="Platform report summary">
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Registered Owners</span>
      <span class="kpi-tag {{ $ownerStats['pending'] > 0 ? 'warn' : '' }}">
        {{ $ownerStats['pending'] > 0 ? $ownerStats['pending'] . ' Pending' : 'Verified' }}
      </span>
    </div>
    <div class="kpi-value">{{ $ownerStats['total'] }}</div>
    <div class="kpi-meta">{{ $ownerStats['approved'] }} active · {{ $ownerStats['suspended'] }} suspended</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Total Properties</span>
      <span class="kpi-tag">{{ $propertyStats['occupancyPct'] }}% Occupied</span>
    </div>
    <div class="kpi-value">{{ $propertyStats['total'] }}</div>
    <div class="kpi-meta">{{ $propertyStats['available'] }} available · {{ $propertyStats['rented'] }} rented</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Registered Customers</span>
      <span class="kpi-tag">Active</span>
    </div>
    <div class="kpi-value">{{ $customerStats['total'] }}</div>
    <div class="kpi-meta">{{ $customerStats['active'] }} active renter account(s)</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Platform Bookings</span>
      <span class="kpi-tag {{ $bookingStats['pending'] > 0 ? 'warn' : '' }}">{{ $bookingStats['approvalPct'] }}% Approved</span>
    </div>
    <div class="kpi-value">{{ $bookingStats['total'] }}</div>
    <div class="kpi-meta">{{ $bookingStats['pending'] }} pending · {{ $bookingStats['rejected'] }} rejected</div>
  </div>
</section>

<!-- Visual Charts Row: Booking Activity Trend + Platform Occupancy Donut -->
<section class="two-col-grid">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Platform Booking Activity</h3>
        <p class="card-subtitle">Total vs approved booking requests across the last 6 months</p>
      </div>
      <div class="chart-legend">
        <span class="legend-item"><span class="legend-swatch" style="background:#cbd5e1;"></span>Total</span>
        <span class="legend-item"><span class="legend-swatch" style="background:#2563eb;"></span>Approved</span>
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
      <div class="svg-chart-wrap">
        <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" style="width:100%;height:auto;display:block;" role="img" aria-label="6-month booking activity chart">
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
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Platform Occupancy Split</h3>
        <p class="card-subtitle">Active rented vs available units across all owners</p>
      </div>
    </div>
    <div class="card-body">
      @php
        $radius = 64;
        $circumference = 2 * pi() * $radius;
        $rentedArc = $propertyStats['total'] > 0 ? ($propertyStats['rented'] / $propertyStats['total']) * $circumference : 0;
        $availArc = $circumference - $rentedArc;
      @endphp
      <div class="occupancy-chart-wrap">
        <svg class="donut-svg" viewBox="0 0 180 180" aria-label="Platform occupancy chart">
          <circle cx="90" cy="90" r="{{ $radius }}" fill="none" stroke="#cbd5e1" stroke-width="22" />
          <circle
            cx="90"
            cy="90"
            r="{{ $radius }}"
            fill="none"
            stroke="#2563eb"
            stroke-width="22"
            stroke-dasharray="{{ number_format($rentedArc, 1, '.', '') }} {{ number_format($availArc, 1, '.', '') }}"
            transform="rotate(-90 90 90)"
            stroke-linecap="round"
          />
          <text x="90" y="84" text-anchor="middle" font-size="26" font-weight="700" fill="#0f172a">{{ $propertyStats['occupancyPct'] }}%</text>
          <text x="90" y="106" text-anchor="middle" font-size="12" font-weight="500" fill="#64748b">Occupied</text>
        </svg>

        <div class="occupancy-legend">
          <div class="occupancy-stat-row">
            <span class="legend-item"><span class="legend-swatch" style="background:#2563eb;"></span> Rented Units</span>
            <strong>{{ $propertyStats['rented'] }}</strong>
          </div>
          <div class="occupancy-stat-row">
            <span class="legend-item"><span class="legend-swatch" style="background:#cbd5e1;"></span> Available Units</span>
            <strong>{{ $propertyStats['available'] }}</strong>
          </div>
          <div class="occupancy-stat-row">
            <span>Pending Listing Approval</span>
            <strong>{{ $propertyStats['pendingListing'] }}</strong>
          </div>
          <div class="occupancy-stat-row">
            <span>Archived Properties</span>
            <strong>{{ $propertyStats['archived'] }}</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Distribution Bars Row: Property Types + Top 5 Locations -->
<section class="two-col-grid">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Properties by Type</h3>
        <p class="card-subtitle">Share across residential and commercial categories</p>
      </div>
    </div>
    <div class="card-body">
      <div style="display:flex;flex-direction:column;gap:14px;">
        @forelse($byType as $row)
          <div>
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.86rem;margin-bottom:6px;">
              <span style="font-weight:600;color:var(--text-primary);">{{ $row->type }}</span>
              <span style="color:var(--text-muted);"><strong style="color:var(--text-primary);">{{ $row->total }}</strong> ({{ $row->pct }}%)</span>
            </div>
            <div style="height:8px;border-radius:999px;background:var(--bg-muted);overflow:hidden;">
              <div style="height:100%;width:{{ max(4, $row->pct) }}%;border-radius:999px;background:linear-gradient(90deg,#2563eb,#0ea5e9);"></div>
            </div>
          </div>
        @empty
          <p class="text-muted">No properties recorded yet.</p>
        @endforelse
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Top 5 Locations</h3>
        <p class="card-subtitle">Highest property concentration across cities</p>
      </div>
    </div>
    <div class="card-body">
      <div style="display:flex;flex-direction:column;gap:14px;">
        @forelse($byLocation as $row)
          <div>
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.86rem;margin-bottom:6px;">
              <span style="font-weight:600;color:var(--text-primary);">{{ $row->location }}</span>
              <span style="color:var(--text-muted);"><strong style="color:var(--text-primary);">{{ $row->total }}</strong> ({{ $row->pct }}%)</span>
            </div>
            <div style="height:8px;border-radius:999px;background:var(--bg-muted);overflow:hidden;">
              <div style="height:100%;width:{{ max(4, $row->pct) }}%;border-radius:999px;background:linear-gradient(90deg,#0284c7,#38bdf8);"></div>
            </div>
          </div>
        @empty
          <p class="text-muted">No location data yet.</p>
        @endforelse
      </div>
    </div>
  </div>
</section>

<!-- Owner Portfolio Breakdown Table -->
<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Owner Portfolio Breakdown</h3>
      <p class="card-subtitle">Property counts, occupancy split, active tenants, and booking volume per owner</p>
    </div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Owner / Business</th>
          <th>Status</th>
          <th>Total Units</th>
          <th>Available / Rented</th>
          <th>Active Tenants</th>
          <th>Bookings</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($ownerBreakdown as $own)
          @php
            $prof = $own->ownerProfile;
            $isSusp = ($prof?->account_status === 'suspended' || ! $own->is_active);
            $approval = $prof?->approval_status ?? 'pending';
            $badgeClass = $isSusp ? 'badge-overdue' : ($approval === 'approved' ? 'badge-paid' : ($approval === 'rejected' ? 'badge-overdue' : 'badge-pending'));
            $statusLabel = $isSusp ? 'Suspended' : ucfirst($approval);
          @endphp
          <tr>
            <td>
              <a href="{{ route('super-admin.owners.show', $own) }}" class="cell-title" style="color:var(--primary);">{{ $prof?->business_name ?? $own->name }}</a>
              <span class="cell-sub">{{ $own->name }} · {{ $prof?->city ?? '—' }}</span>
            </td>
            <td><span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span></td>
            <td><strong>{{ $own->total_properties }}</strong></td>
            <td>
              <span class="cell-title" style="font-weight:500;">{{ $own->available_properties }} open · {{ $own->rented_properties }} rented</span>
            </td>
            <td>{{ $own->active_tenants }}</td>
            <td>
              <span class="cell-title" style="font-weight:500;">{{ $own->total_bookings }} total</span>
              @if($own->pending_bookings > 0)
                <span class="cell-sub">{{ $own->pending_bookings }} pending</span>
              @endif
            </td>
            <td>
              <a href="{{ route('super-admin.owners.show', $own) }}" class="btn btn-secondary btn-sm">Inspect</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-muted" style="text-align:center;padding:24px;">No owner records yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $ownerBreakdown->links('partials.pagination') }}
</section>
@endsection
