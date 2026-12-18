@php
  $seoTitle = trim($__env->yieldContent('title', 'NexRent — Direct-Owner Homes, Apartments & Shops for Rent'));
  $seoDescription = trim($__env->yieldContent('meta_description', 'Browse verified direct-owner apartments, family houses, villas, studios, and commercial shops for rent with transparent pricing and zero brokerage at NexRent.'));
  $seoCanonical = trim($__env->yieldContent('canonical', url()->current()));
  $seoRobots = trim($__env->yieldContent('robots', 'index, follow, max-image-preview:large'));
  $seoOgType = trim($__env->yieldContent('og_type', 'website'));
  $seoOgImage = trim($__env->yieldContent('og_image', asset('user/assets/images/hero-cityscape.jpg')));
  $seoOgImageAlt = trim($__env->yieldContent('og_image_alt', 'NexRent — Direct-Owner Rental Properties'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDescription }}">
  <meta name="robots" content="{{ $seoRobots }}">
  <meta name="theme-color" content="#0f233f">
  <link rel="canonical" href="{{ $seoCanonical }}">
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}?v=2">

  <meta property="og:site_name" content="NexRent">
  <meta property="og:locale" content="en_IN">
  <meta property="og:type" content="{{ $seoOgType }}">
  <meta property="og:title" content="{{ $seoTitle }}">
  <meta property="og:description" content="{{ $seoDescription }}">
  <meta property="og:url" content="{{ $seoCanonical }}">
  <meta property="og:image" content="{{ $seoOgImage }}">
  <meta property="og:image:alt" content="{{ $seoOgImageAlt }}">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $seoTitle }}">
  <meta name="twitter:description" content="{{ $seoDescription }}">
  <meta name="twitter:image" content="{{ $seoOgImage }}">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('user/css/style.css') }}">
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('user/css/responsive.css') }}">
  @stack('schema')
</head>
<body data-page="@yield('page', 'home')">
  <header id="site-header" class="site-header">
    <div class="container navbar">
      <a href="{{ route('home') }}" class="brand-logo">
        <span class="brand-icon" aria-hidden="true">
          <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M7.5 13.5L16 6.5L24.5 13.5V25C24.5 25.5523 24.0523 26 23.5 26H8.5C7.94772 26 7.5 25.5523 7.5 25V13.5Z" fill="rgba(255,255,255,0.14)"/>
            <path d="M5.5 14L16 5.5L26.5 14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M10.5 24.5V15.5L21.5 24.5V15.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="16" cy="11.2" r="1.6" fill="#93c5fd"/>
          </svg>
        </span>
        <span class="brand-name">NexRent</span>
      </a>

      <nav class="nav-links" aria-label="Primary Navigation">
        <a href="{{ route('home') }}" class="nav-link {{ ($activePage ?? '') === 'home' ? 'active' : '' }}">Home</a>
        <a href="{{ route('properties.index') }}" class="nav-link {{ ($activePage ?? '') === 'properties' ? 'active' : '' }}">Properties</a>
        <a href="{{ route('home') }}#about" class="nav-link">About</a>
        <a href="{{ route('home') }}#why-choose-us" class="nav-link">Why Us</a>
        <a href="{{ route('home') }}#faq" class="nav-link">FAQ</a>
        <a href="{{ route('home') }}#contact" class="nav-link">Contact</a>
      </nav>

      <div class="nav-actions">
        @auth
          @if(auth()->user()->isCustomer())
            @php
              $parts = preg_split('/\s+/', trim(auth()->user()->name));
              $initials = collect($parts)->take(2)->map(fn($p) => strtoupper(substr($p, 0, 1)))->implode('');
              $firstName = $parts[0] ?? auth()->user()->name;
            @endphp
            <div class="user-pill" title="{{ auth()->user()->email }}">
              <span class="user-avatar">{{ $initials }}</span>
              <span>{{ $firstName }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
              @csrf
              <button type="submit" class="btn btn-outline btn-sm btn-pill">Logout</button>
            </form>
          @elseif(auth()->user()->isOwner())
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline btn-sm btn-pill">Owner Portal</a>
          @elseif(auth()->user()->isSuperAdmin())
            <a href="{{ route('super-admin.dashboard') }}" class="btn btn-outline btn-sm btn-pill">Super Admin</a>
          @endif
        @else
          <a href="{{ route('properties.index') }}" class="btn btn-ghost btn-sm nav-browse-link">Explore</a>
          <a href="{{ route('login') }}" class="btn btn-primary btn-sm btn-pill">Login</a>
        @endauth
      </div>

      <button type="button" id="mobile-menu-toggle" class="mobile-menu-btn" aria-label="Toggle Menu" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </header>

  @if(session('success') || session('error'))
    <div id="toast-container" class="toast-container">
      @if(session('success'))
        <div class="toast toast-success">{{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="toast" style="border-left:4px solid #dc2626;">{{ session('error') }}</div>
      @endif
    </div>
  @endif

  <main>
    @yield('content')
  </main>

  <footer id="site-footer" class="site-footer">
    <div class="container">
      <!-- Brand + Navigation + Categories + Contact Columns -->
      <div class="footer-columns" data-reveal="up">
        <div class="footer-brand-col">
          <a href="{{ route('home') }}" class="brand-logo footer-brand-logo">
            <span class="footer-brand-mark" aria-hidden="true">
              <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M5.5 14L16 5.5L26.5 14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M10.5 24.5V15.5L21.5 24.5V15.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="16" cy="11.2" r="1.6" fill="#93c5fd"/>
              </svg>
            </span>
            <span class="brand-name">NexRent</span>
          </a>
          <p>Reliable multi-owner residential and commercial rentals designed around direct owner transparency and zero brokerage.</p>
          <div class="footer-action-links">
            <a href="{{ route('properties.index') }}" class="footer-pill-link">Explore Rentals &nearr;</a>
            <a href="{{ route('admin.register') }}" class="footer-pill-link">Partner Portal &nearr;</a>
          </div>
        </div>

        <div class="footer-nav-col">
          <h3 class="footer-heading">Navigation</h3>
          <ul class="footer-links">
            <li><a href="{{ route('home') }}">Home</a></li>
            <li><a href="{{ route('properties.index') }}">All Properties</a></li>
            <li><a href="{{ route('home') }}#about">About Us</a></li>
            <li><a href="{{ route('home') }}#why-choose-us">Why Choose Us</a></li>
            <li><a href="{{ route('home') }}#faq">FAQ</a></li>
          </ul>
        </div>

        <div class="footer-nav-col">
          <h3 class="footer-heading">Categories</h3>
          <ul class="footer-links">
            <li><a href="{{ route('properties.index', ['type' => 'Apartment']) }}">Apartments</a></li>
            <li><a href="{{ route('properties.index', ['type' => 'House']) }}">Family Houses</a></li>
            <li><a href="{{ route('properties.index', ['type' => 'Villa']) }}">Duplex Villas</a></li>
            <li><a href="{{ route('properties.index', ['type' => 'Studio']) }}">Studio Suites</a></li>
            <li><a href="{{ route('properties.index', ['type' => 'Shops']) }}">Commercial Shops</a></li>
          </ul>
        </div>

        <div class="footer-contact-col">
          <h3 class="footer-heading">Contact</h3>
          <ul class="footer-links">
            <li><span>{{ $ownerInfo['name'] }}</span></li>
            <li><a href="tel:{{ preg_replace('/\s+/', '', $ownerInfo['mobile']) }}">{{ $ownerInfo['mobile'] }}</a></li>
            <li><a href="mailto:{{ $ownerInfo['email'] }}">{{ $ownerInfo['email'] }}</a></li>
            <li><a href="{{ route('admin.register') }}">List Your Property</a></li>
            <li><a href="{{ route('admin.login') }}">Owner Admin Portal</a></li>
          </ul>
        </div>
      </div>

      <!-- Row 3: Full-Width Giant Translucent Display Wordmark (Clevaro Signature Backdrop) -->
      <div class="footer-backdrop-wordmark" data-reveal="rise" aria-hidden="true">
        <svg viewBox="0 0 740 138" preserveAspectRatio="xMidYMid meet" role="presentation">
          <text x="50%" y="118" text-anchor="middle" font-family="Manrope, sans-serif" font-weight="800" font-size="146" letter-spacing="-4" fill="rgba(147, 197, 253, 0.16)">NEXRENT</text>
        </svg>
      </div>

      <!-- Row 4: Bottom Bar -->
      <div class="footer-bottom">
        <span>&copy; {{ date('Y') }} NexRent. All rights reserved.</span>
        <div class="footer-bottom-links">
          <a href="{{ route('admin.register') }}">List Property</a>
          <a href="{{ route('admin.login') }}">Owner Portal</a>
          <span class="footer-rights">Rights @ <a href="https://nexgendev.in" target="_blank" rel="noopener noreferrer">nexgendev.in</a></span>
        </div>
      </div>
    </div>
  </footer>

  <script src="{{ asset('user/js/ui.js') }}"></script>
  @stack('scripts')
</body>
</html>
