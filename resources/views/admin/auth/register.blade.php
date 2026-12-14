<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Owner Registration — NexRent Owner Portal</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}" />
  <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}" />
</head>
<body class="login-page" data-page="register">
  <main class="login-stage">
    <div class="login-card" style="max-width:1100px;">
      <section class="login-showcase" aria-hidden="true">
        <div class="login-showcase-bg"></div>
        <div class="login-showcase-overlay"></div>

        <div class="login-showcase-content">
          <div class="login-showcase-top">
            <div class="login-showcase-brand">
              <span class="brand-logo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M3 10.5L12 3l9 7.5" />
                  <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5" />
                  <path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6" />
                </svg>
              </span>
              <span>NexRent</span>
            </div>
            <span class="login-showcase-badge">Owner Onboarding</span>
          </div>

          <div class="login-showcase-bottom">
            <div class="login-showcase-hero">
              <div class="login-showcase-eyebrow">Multi-Owner Platform</div>
              <h2>List your properties and manage tenants with ease.</h2>
              <p>
                Join NexRent's verified owner network. Publish properties to our unified User Portal and manage leases, bookings, and rent collections privately.
              </p>
            </div>

            <div class="login-glass-preview">
              <div>
                <div class="glass-stat-label">Step 1</div>
                <div class="glass-stat-value">Register</div>
              </div>
              <div>
                <div class="glass-stat-label">Step 2</div>
                <div class="glass-stat-value">Approval</div>
              </div>
              <div>
                <div class="glass-stat-label">Step 3</div>
                <div class="glass-stat-value">Publish</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="login-panel" style="padding:36px 36px;">
        <div class="login-form-shell" style="max-width:460px;">
          <div class="login-mobile-brand">
            <span class="brand-logo-icon">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 10.5L12 3l9 7.5" />
                <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5" />
                <path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6" />
              </svg>
            </span>
            <span>NexRent Owner</span>
          </div>

          <div class="login-header" style="margin-bottom:20px;">
            <span class="login-access-pill">Property Owner Sign Up</span>
            <h1>Create Owner Account</h1>
            <p>Submit your owner profile for platform verification.</p>
          </div>

          <form method="POST" action="{{ route('admin.register.submit') }}" class="login-form" novalidate>
            @csrf

            <div class="form-grid" style="gap:12px;">
              <div class="form-group">
                <label for="regName" class="form-label">Owner Full Name <span class="required-star">*</span></label>
                <input type="text" id="regName" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Your full name" required />
                @error('name')<div class="form-error">{{ $message }}</div>@enderror
              </div>

              <div class="form-group">
                <label for="regBusiness" class="form-label">Business / Portfolio Name <span class="required-star">*</span></label>
                <input type="text" id="regBusiness" name="business_name" value="{{ old('business_name') }}" class="form-control @error('business_name') is-invalid @enderror" placeholder="e.g. Sri Lakshmi Homes" required />
                @error('business_name')<div class="form-error">{{ $message }}</div>@enderror
              </div>

              <div class="form-group">
                <label for="regEmail" class="form-label">Login Email <span class="required-star">*</span></label>
                <input type="email" id="regEmail" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="owner@example.com" required />
                @error('email')<div class="form-error">{{ $message }}</div>@enderror
              </div>

              <div class="form-group">
                <label for="regMobile" class="form-label">Contact Mobile <span class="required-star">*</span></label>
                <input type="tel" id="regMobile" name="mobile" value="{{ old('mobile') }}" class="form-control @error('mobile') is-invalid @enderror" placeholder="10-digit mobile number" required />
                @error('mobile')<div class="form-error">{{ $message }}</div>@enderror
              </div>

              <div class="form-group">
                <label for="regCity" class="form-label">City <span class="required-star">*</span></label>
                <input type="text" id="regCity" name="city" value="{{ old('city') }}" class="form-control @error('city') is-invalid @enderror" placeholder="e.g. Madurai" required />
                @error('city')<div class="form-error">{{ $message }}</div>@enderror
              </div>

              <div class="form-group">
                <label for="regPublicEmail" class="form-label">Public Inquiry Email</label>
                <input type="email" id="regPublicEmail" name="public_email" value="{{ old('public_email') }}" class="form-control @error('public_email') is-invalid @enderror" placeholder="Optional customer email" />
                @error('public_email')<div class="form-error">{{ $message }}</div>@enderror
              </div>

              <div class="form-group full-width">
                <label for="regAddress" class="form-label">Office / Residential Address</label>
                <input type="text" id="regAddress" name="address" value="{{ old('address') }}" class="form-control @error('address') is-invalid @enderror" placeholder="Optional street address" />
                @error('address')<div class="form-error">{{ $message }}</div>@enderror
              </div>

              <div class="form-group">
                <label for="regPassword" class="form-label">Password <span class="required-star">*</span></label>
                <input type="password" id="regPassword" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Min. 8 characters" required />
                @error('password')<div class="form-error">{{ $message }}</div>@enderror
              </div>

              <div class="form-group">
                <label for="regPasswordConfirm" class="form-label">Confirm Password <span class="required-star">*</span></label>
                <input type="password" id="regPasswordConfirm" name="password_confirmation" class="form-control" placeholder="Repeat password" required />
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block login-submit-btn" style="margin-top:16px;">
              <span>Register Owner Account</span>
            </button>
          </form>

          <div class="login-back-row" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <a href="{{ route('admin.login') }}" class="login-back-link">Already registered? Sign In</a>
            <a href="{{ route('home') }}" class="login-back-link">Back to User Portal</a>
          </div>
        </div>
      </section>
    </div>
  </main>
</body>
</html>
