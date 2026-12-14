<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Super Admin Sign In — NexRent by NexGenDev</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}" />
  <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}" />
</head>
<body class="login-page" data-page="super-admin-login">
  <main class="login-stage">
    <div class="login-card">
      <section class="login-showcase" aria-hidden="true">
        <div class="login-showcase-bg"></div>
        <div class="login-showcase-overlay"></div>

        <div class="login-showcase-content">
          <div class="login-showcase-top">
            <div class="login-showcase-brand">
              <span class="brand-logo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 2L2 7l10 5 10-5-10-5z" />
                  <path d="M2 17l10 5 10-5" />
                  <path d="M2 12l10 5 10-5" />
                </svg>
              </span>
              <span>NexRent</span>
            </div>
            <span class="login-showcase-badge">NexGenDev Super Admin</span>
          </div>

          <div class="login-showcase-bottom">
            <div class="login-showcase-hero">
              <div class="login-showcase-eyebrow">Platform Governance Console</div>
              <h2>Full platform visibility across owners, listings &amp; bookings.</h2>
              <p>
                Approve property owners, moderate public listings, monitor booking flow, and configure platform-wide rules from one central control center.
              </p>
            </div>

            <div class="login-glass-preview">
              <div>
                <div class="glass-stat-label">Governance</div>
                <div class="glass-stat-value">Owners</div>
              </div>
              <div>
                <div class="glass-stat-label">Oversight</div>
                <div class="glass-stat-value">Listings</div>
              </div>
              <div>
                <div class="glass-stat-label">Analytics</div>
                <div class="glass-stat-value">Platform</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="login-panel">
        <div class="login-form-shell">
          <div class="login-mobile-brand">
            <span class="brand-logo-icon">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2L2 7l10 5 10-5-10-5z" />
                <path d="M2 17l10 5 10-5" />
                <path d="M2 12l10 5 10-5" />
              </svg>
            </span>
            <span>NexGenDev Console</span>
          </div>

          <div class="login-header">
            <span class="login-access-pill">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
              </svg>
              Super Admin Access
            </span>
            <h1>Platform Control</h1>
            <p>Sign in with your NexGenDev Super Admin credentials.</p>
          </div>

          <form method="POST" action="{{ route('super-admin.login.submit') }}" class="login-form" novalidate>
            @csrf
            @if(session('error'))
              <div class="form-error" style="margin-bottom:12px;">{{ session('error') }}</div>
            @endif
            @if(session('success'))
              <div style="margin-bottom:12px;padding:10px 12px;border-radius:8px;background:var(--status-paid-bg);color:var(--status-paid-text);font-size:0.86rem;">{{ session('success') }}</div>
            @endif
            <div class="form-group">
              <label for="saEmail" class="form-label">Email Address <span class="required-star">*</span></label>
              <div class="login-input-wrap">
                <span class="login-input-icon" aria-hidden="true">
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </span>
                <input type="email" id="saEmail" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="Enter Your Email Address" autocomplete="email" required />
              </div>
              @error('email')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="saPassword" class="form-label">Password <span class="required-star">*</span></label>
              <div class="login-input-wrap password-input-wrap">
                <span class="login-input-icon" aria-hidden="true">
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <input type="password" id="saPassword" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password" autocomplete="current-password" required />
                <button
                  type="button"
                  class="password-toggle-btn"
                  id="toggleSaPasswordBtn"
                  aria-label="Show password"
                  title="Show or hide password"
                >
                  <svg id="saEyeOpenIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                    <circle cx="12" cy="12" r="3" />
                  </svg>
                  <svg id="saEyeClosedIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                    <line x1="1" y1="1" x2="23" y2="23" />
                  </svg>
                </button>
              </div>
              @error('password')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block login-submit-btn">
              <span>Sign In to Super Admin</span>
            </button>
          </form>

          <div class="login-back-row">
            <a href="{{ route('home') }}" class="login-back-link">Back to User Portal</a>
          </div>
        </div>
      </section>
    </div>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const toggleBtn = document.getElementById('toggleSaPasswordBtn');
      const passwordInput = document.getElementById('saPassword');
      const eyeOpen = document.getElementById('saEyeOpenIcon');
      const eyeClosed = document.getElementById('saEyeClosedIcon');

      if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function () {
          const showing = passwordInput.type === 'password';
          passwordInput.type = showing ? 'text' : 'password';
          toggleBtn.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
          if (eyeOpen && eyeClosed) {
            eyeOpen.style.display = showing ? 'none' : 'block';
            eyeClosed.style.display = showing ? 'block' : 'none';
          }
        });
      }
    });
  </script>
</body>
</html>
