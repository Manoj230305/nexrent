<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>@yield('title', 'Dashboard — NexRent Admin Portal')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2" />
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}?v=2" />
  <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}" />
  @stack('styles')
</head>
<body data-page="@yield('page', 'dashboard')">
  @php
    $owner = auth()->user();
    $ownerParts = preg_split('/\s+/', trim($owner?->name ?? 'RN'));
    $ownerInitials = count($ownerParts) === 1
        ? strtoupper(substr($ownerParts[0], 0, 2))
        : strtoupper(substr($ownerParts[0], 0, 1) . substr(end($ownerParts), 0, 1));
    $unpaidCount = $adminShell['unpaidRentCount'] ?? 0;
    $pendingBookingsCount = $adminShell['pendingBookingsCount'] ?? 0;
    $overdueRecords = $adminShell['overdueRecords'] ?? collect();
    $pendingBookings = $adminShell['pendingBookings'] ?? collect();
    $notifCount = $overdueRecords->count() + $pendingBookings->count();
  @endphp

  <div class="app-shell">
    <aside class="sidebar" id="appSidebar">
      <div class="sidebar-header">
        <a href="{{ route('admin.dashboard') }}" class="brand-logo">
          <span class="brand-logo-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6"/></svg>
          </span>
          <span>
            NexRent
            <span class="brand-sub">Admin Portal</span>
          </span>
        </a>
        <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close sidebar">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>

      <nav class="sidebar-nav" aria-label="Primary Navigation">
        <div class="sidebar-section-label">Main Menu</div>
        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ ($activePage ?? '') === 'dashboard' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
          <span>Dashboard</span>
        </a>

        <a href="{{ Route::has('admin.properties.index') ? route('admin.properties.index') : '#' }}" class="nav-link {{ ($activePage ?? '') === 'properties' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>
          <span>Property Management</span>
        </a>

        <a href="{{ Route::has('admin.bookings.index') ? route('admin.bookings.index') : '#' }}" class="nav-link {{ ($activePage ?? '') === 'bookings' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <span>Booking Requests</span>
          @if($pendingBookingsCount > 0)
            <span class="nav-badge">{{ $pendingBookingsCount }}</span>
          @endif
        </a>

        <a href="{{ Route::has('admin.tenants.index') ? route('admin.tenants.index') : '#' }}" class="nav-link {{ ($activePage ?? '') === 'tenants' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>Tenant Management</span>
        </a>

        <a href="{{ Route::has('admin.rent.index') ? route('admin.rent.index') : '#' }}" class="nav-link {{ ($activePage ?? '') === 'rent' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><path d="M7 15h3"/></svg>
          <span>Rent Tracking</span>
          @if($unpaidCount > 0)
            <span class="nav-badge">{{ $unpaidCount }}</span>
          @endif
        </a>

        <a href="{{ Route::has('admin.reports.index') ? route('admin.reports.index') : '#' }}" class="nav-link {{ ($activePage ?? '') === 'reports' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
          <span>Reports</span>
        </a>

        <a href="{{ Route::has('admin.settings.index') ? route('admin.settings.index') : '#' }}" class="nav-link {{ ($activePage ?? '') === 'settings' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          <span>Settings</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <form method="POST" action="{{ route('admin.logout') }}">
          @csrf
          <button type="submit" class="nav-link nav-link-logout" style="width:100%;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Logout</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="main-wrapper">
      <header class="topbar" id="appTopbar">
        <div class="topbar-left">
          <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <a href="{{ route('admin.dashboard') }}" class="topbar-brand-mobile">
            <span class="brand-logo-icon" style="width:30px;height:30px;border-radius:8px;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>
            </span>
            <span>NexRent</span>
          </a>
          <div class="topbar-title-group">
            <div class="topbar-breadcrumb">@yield('breadcrumb', 'NexRent / Overview')</div>
            <h1 class="topbar-page-title">@yield('page_title', 'Dashboard')</h1>
          </div>
        </div>

        <div class="topbar-right">
          <a href="{{ route('home') }}" target="_blank" class="btn btn-secondary btn-sm topbar-portal-btn" title="View User Portal" aria-label="View User Portal">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            <span class="topbar-portal-label">View User Portal</span>
          </a>

          <div class="dropdown" id="notifDropdownWrap">
            <button type="button" class="topbar-icon-btn" id="notifTrigger" aria-label="Notifications" aria-expanded="false">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
              @if($notifCount > 0)
                <span class="notif-dot" id="notifUnreadDot"></span>
              @endif
            </button>
            <div class="dropdown-menu" id="notifMenu">
              <div class="dropdown-header">
                <span class="notif-header-left">
                  Notifications
                  @if($notifCount > 0)
                    <span class="notif-count-pill">{{ $notifCount }}</span>
                  @endif
                </span>
              </div>
              <div class="notif-list">
                @forelse($overdueRecords as $rec)
                  <div class="notif-item unread">
                    <span class="notif-icon-badge danger">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </span>
                    <div class="notif-body">
                      <div class="notif-title">Overdue Rent: {{ $rec->tenant?->name ?? 'Tenant' }}</div>
                      <div class="notif-meta">₹{{ number_format($rec->balance, 0) }} due {{ $rec->due_date?->format('d M Y') }} · {{ $rec->property?->name }}</div>
                    </div>
                  </div>
                @empty
                @endforelse

                @foreach($pendingBookings as $req)
                  <div class="notif-item unread">
                    <span class="notif-icon-badge warn">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </span>
                    <div class="notif-body">
                      <div class="notif-title">Booking Request: {{ $req->customer_name }}</div>
                      <div class="notif-meta">{{ $req->property?->name }} · Ref {{ $req->reference_no }}</div>
                    </div>
                  </div>
                @endforeach

                @if($notifCount === 0)
                  <div class="notif-item"><div class="notif-meta">No pending alerts right now.</div></div>
                @endif
              </div>
            </div>
          </div>

          <div class="dropdown" id="profileDropdownWrap">
            <button type="button" class="profile-trigger" id="profileTrigger" aria-expanded="false">
              <span class="avatar-circle" id="topbarAvatar">{{ $ownerInitials }}</span>
              <span class="profile-meta">
                <span class="profile-name" id="topbarOwnerName">{{ $owner?->name }}</span>
                <span class="profile-role">Owner &amp; Admin</span>
              </span>
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>

            <div class="dropdown-menu dropdown-menu-sm" id="profileMenu">
              <div class="dropdown-header" style="display:block;">
                <div style="font-size:0.84rem;font-weight:600;color:var(--text-primary);">{{ $owner?->name }}</div>
                <div style="font-size:0.75rem;color:var(--text-muted);font-weight:400;">{{ $owner?->email }}</div>
              </div>
              <a href="{{ Route::has('admin.settings.index') ? route('admin.settings.index') : '#' }}" class="dropdown-item">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="3"/></svg>
                <span>Account Settings</span>
              </a>
              <div class="dropdown-divider"></div>
              <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="dropdown-item danger" style="width:100%;">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                  <span>Logout</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      </header>

      @if(session('success') || session('error'))
        <div id="toastContainer" class="toast-container">
          @if(session('success'))
            <div class="toast" role="status">
              <span class="toast-icon" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg></span>
              <span class="toast-msg">{{ session('success') }}</span>
              <button type="button" class="toast-close" aria-label="Dismiss">&times;</button>
            </div>
          @endif
          @if(session('error'))
            <div class="toast toast-error" role="status">
              <span class="toast-icon" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></span>
              <span class="toast-msg">{{ session('error') }}</span>
              <button type="button" class="toast-close" aria-label="Dismiss">&times;</button>
            </div>
          @endif
        </div>
      @endif

      <main class="page-content">
        @yield('content')
      </main>
    </div>
  </div>

  <script src="{{ asset('admin/js/ui.js') }}"></script>
  @stack('scripts')
</body>
</html>
