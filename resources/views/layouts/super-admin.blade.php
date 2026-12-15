<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>@yield('title', 'Dashboard — NexGenDev Super Admin')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2" />
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}?v=2" />
  <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}" />
  @stack('styles')
</head>
<body data-page="@yield('page', 'dashboard')">
  @php
    $admin = auth()->user();
    $parts = preg_split('/\s+/', trim($admin?->name ?? 'SA'));
    $initials = count($parts) === 1
        ? strtoupper(substr($parts[0], 0, 2))
        : strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
    $pendingOwnersCount = $superAdminShell['pendingOwnersCount'] ?? 0;
    $pendingListingsCount = $superAdminShell['pendingListingsCount'] ?? 0;
  @endphp

  <div class="app-shell">
    <aside class="sidebar" id="appSidebar">
      <div class="sidebar-header">
        <a href="{{ route('super-admin.dashboard') }}" class="brand-logo">
          <span class="brand-logo-icon" style="background:linear-gradient(135deg,#0f172a,#1d4ed8);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
          </span>
          <span>
            NexRent
            <span class="brand-sub">Super Admin</span>
          </span>
        </a>
        <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close sidebar">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>

      <nav class="sidebar-nav" aria-label="Super Admin Navigation">
        <div class="sidebar-section-label">NexGenDev Console</div>
        <a href="{{ route('super-admin.dashboard') }}" class="nav-link {{ ($activePage ?? '') === 'dashboard' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
          <span>Dashboard</span>
        </a>

        <a href="{{ route('super-admin.owners.index') }}" class="nav-link {{ ($activePage ?? '') === 'owners' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>Owner Management</span>
          @if($pendingOwnersCount > 0)
            <span class="nav-badge">{{ $pendingOwnersCount }}</span>
          @endif
        </a>

        <a href="{{ route('super-admin.properties.index') }}" class="nav-link {{ ($activePage ?? '') === 'properties' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
          <span>Property Oversight</span>
          @if($pendingListingsCount > 0)
            <span class="nav-badge">{{ $pendingListingsCount }}</span>
          @endif
        </a>

        <a href="{{ route('super-admin.bookings.index') }}" class="nav-link {{ ($activePage ?? '') === 'bookings' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <span>Booking Oversight</span>
        </a>

        <a href="{{ route('super-admin.customers.index') }}" class="nav-link {{ ($activePage ?? '') === 'customers' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <span>Customers</span>
        </a>

        <a href="{{ route('super-admin.reports.index') }}" class="nav-link {{ ($activePage ?? '') === 'reports' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
          <span>Platform Reports</span>
        </a>

        <a href="{{ route('super-admin.settings.index') }}" class="nav-link {{ ($activePage ?? '') === 'settings' ? 'active' : '' }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          <span>Settings</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <form method="POST" action="{{ route('super-admin.logout') }}">
          @csrf
          <button type="submit" class="nav-link nav-link-logout" style="width:100%;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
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
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <div class="topbar-title-group">
            <div class="topbar-breadcrumb">@yield('breadcrumb', 'NexGenDev / Super Admin')</div>
            <h1 class="topbar-page-title">@yield('page_title', 'Platform Dashboard')</h1>
          </div>
        </div>

        <div class="topbar-right">
          <a href="{{ route('home') }}" target="_blank" class="btn btn-secondary btn-sm topbar-portal-btn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            <span class="topbar-portal-label">View User Portal</span>
          </a>

          <div class="dropdown" id="profileDropdownWrap">
            <button type="button" class="profile-trigger" id="profileTrigger" aria-expanded="false">
              <span class="avatar-circle" style="background:#0f172a;color:#fff;">{{ $initials }}</span>
              <span class="profile-meta">
                <span class="profile-name">{{ $admin?->name }}</span>
                <span class="profile-role">NexGenDev · Super Admin</span>
              </span>
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </button>

            <div class="dropdown-menu dropdown-menu-sm" id="profileMenu">
              <div class="dropdown-header" style="display:block;">
                <div style="font-size:0.84rem;font-weight:600;color:var(--text-primary);">{{ $admin?->name }}</div>
                <div style="font-size:0.75rem;color:var(--text-muted);font-weight:400;">{{ $admin?->email }}</div>
              </div>
              <a href="{{ route('super-admin.settings.index') }}" class="dropdown-item">
                <span>Platform &amp; Profile Settings</span>
              </a>
              <div class="dropdown-divider"></div>
              <form method="POST" action="{{ route('super-admin.logout') }}">
                @csrf
                <button type="submit" class="dropdown-item danger" style="width:100%;">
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
