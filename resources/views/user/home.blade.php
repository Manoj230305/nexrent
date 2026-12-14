@extends('layouts.user')

@section('title', 'NexRent — Direct-Owner Homes, Apartments & Shops for Rent')
@section('meta_description', 'Explore ' . $totalProperties . '+ direct-owner rental apartments, houses, villas, studios, and commercial shops with transparent monthly rent and zero brokerage at NexRent.')
@section('canonical', route('home'))
@section('og_image', asset('user/assets/images/hero-home.jpg'))
@section('og_image_alt', 'Modern residential rental properties managed by NexRent')
@section('page', 'home')

@push('schema')
@php
  $homeSchema = [
      '@context' => 'https://schema.org',
      '@graph' => [
          [
              '@type' => 'WebSite',
              'name' => 'NexRent',
              'url' => route('home'),
              'potentialAction' => [
                  '@type' => 'SearchAction',
                  'target' => route('properties.index') . '?q={search_term_string}',
                  'query-input' => 'required name=search_term_string',
              ],
          ],
          [
              '@type' => 'RealEstateAgent',
              'name' => 'NexRent',
              'url' => route('home'),
              'image' => asset('user/assets/images/hero-home.jpg'),
              'description' => 'Direct-owner residential and commercial rental homes including apartments, houses, villas, studios, and shops with zero brokerage.',
              'telephone' => $ownerInfo['mobile'] ?? '+91 9842392135',
              'email' => $ownerInfo['email'] ?? 'chiwakumar1972@gmail.com',
              'areaServed' => 'Madurai, Tamil Nadu, India',
              'priceRange' => '₹₹',
          ],
      ],
  ];
@endphp
<script type="application/ld+json">{!! json_encode($homeSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<!-- Hero Section -->
<section class="hero-section">
  <img src="{{ asset('user/assets/images/hero-home.jpg') }}" alt="Modern residential apartment exterior" class="hero-bg" width="1376" height="768" fetchpriority="high" decoding="async">
  <div class="hero-overlay"></div>
  <div class="container">
    <div class="hero-content">
      <div class="hero-badge">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        Direct Owner-Managed Residential Rentals
      </div>
      <h1 class="hero-title">Find Your Perfect Place to Call <span>Home</span></h1>
      <p class="hero-subtitle">Explore comfortable and affordable rental properties that fit your lifestyle.</p>
      <div class="hero-cta-group">
        <a href="{{ route('properties.index') }}" class="btn btn-primary btn-lg">
          Explore Properties
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
        <a href="#about" class="btn btn-outline btn-lg" style="background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.35);">
          Learn About Us
        </a>
      </div>

      <div class="hero-stats">
        <div>
          <div class="hero-stat-value">{{ $totalProperties }}+</div>
          <div class="hero-stat-label">Curated Homes</div>
        </div>
        <div>
          <div class="hero-stat-value">0%</div>
          <div class="hero-stat-label">Brokerage Fee</div>
        </div>
        <div>
          <div class="hero-stat-value">100%</div>
          <div class="hero-stat-label">Verified Owner Listings</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Floating Search Bar -->
<section class="hero-search-wrapper" aria-label="Property Quick Search">
  <div class="container">
    <form id="home-search-form" action="{{ route('properties.index') }}" method="GET" class="hero-search-card">
      <div class="search-field">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        <input type="text" name="q" id="home-search-query" placeholder="Search by location or property name (e.g., Madurai, Villa)...">
      </div>

      <div class="search-field">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <select name="type" id="home-search-type" aria-label="Property Type">
          <option value="all">All Property Types</option>
          @foreach(\App\Http\Requests\PropertyRequest::TYPES as $t)
            <option value="{{ $t }}">{{ $t }}</option>
          @endforeach
        </select>
      </div>

      <div class="search-field">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12"/><path d="M6 8h12"/><path d="m6 13 8.5 8"/><path d="M6 13h3"/><path d="M9 13c6.667 0 6.667-10 0-10"/></svg>
        <select name="maxRent" id="home-search-max-rent" aria-label="Maximum Monthly Rent">
          <option value="">Any Max Rent</option>
          <option value="10000">Up to ₹10,000 / mo</option>
          <option value="15000">Up to ₹15,000 / mo</option>
          <option value="20000">Up to ₹20,000 / mo</option>
          <option value="25000">Up to ₹25,000 / mo</option>
          <option value="35000">Up to ₹35,000 / mo</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary btn-lg">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        Search
      </button>
    </form>
  </div>
</section>

<!-- Featured Properties Section -->
<section class="page-section" style="padding-top:16px;">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow">Handpicked Homes</span>
      <h2 class="section-title">Featured Rental Properties</h2>
      <p class="section-subtitle">Discover well-maintained apartments, family houses, villas, studios, and commercial shops ready for immediate move-in.</p>
    </div>

    <div id="featured-properties-grid" class="properties-grid">
      @foreach($featuredProperties as $property)
        @include('user.partials.property-card', ['property' => $property])
      @endforeach
    </div>

    <div class="section-footer-cta">
      <a href="{{ route('properties.index') }}" class="btn btn-secondary btn-lg">
        View All Properties
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
      </a>
    </div>
  </div>
</section>

<!-- About Us Section -->
<section id="about" class="page-section section-alt">
  <div class="container">
    <div class="about-shell">
      <div class="about-grid">
        <div class="about-media">
          <img src="{{ asset('user/assets/images/prop-villa-1.jpg') }}" alt="NexRent quality residential and commercial properties" loading="lazy" decoding="async">
          <div class="about-media-scrim" aria-hidden="true"></div>
          <div class="about-highlight-card">
            <div class="about-stat">
              <strong>10+ Years</strong>
              <span>Property Care Experience</span>
            </div>
            <div class="about-stat-divider" aria-hidden="true"></div>
            <div class="about-stat">
              <strong>Zero Brokerage</strong>
              <span>100% Direct Owner Lease</span>
            </div>
          </div>
        </div>

        <div class="about-content">
          <span class="section-eyebrow">About NexRent</span>
          <h2>Comfortable Living Without Broker Hassles</h2>
          <p>
            NexRent brings together verified direct-owner residential and commercial rental properties on one unified platform. From cozy studios and apartments to spacious villas and commercial shops, every property is managed and leased directly by its verified owner.
          </p>
          <p>
            Browse every listing freely without creating an account. Only when you find the right home and click <strong>Book Now</strong> will we ask you to sign in and send your move-in request.
          </p>
          <ul class="about-checklist">
            <li>
              <span class="about-check-badge" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
              <span>Transparent Monthly Rent</span>
            </li>
            <li>
              <span class="about-check-badge" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
              <span>Direct Owner Communication</span>
            </li>
            <li>
              <span class="about-check-badge" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
              <span>Well-Maintained Interiors</span>
            </li>
            <li>
              <span class="about-check-badge" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
              <span>Simple Booking Requests</span>
            </li>
          </ul>
          <div class="about-actions">
            <a href="{{ route('properties.index') }}" class="btn btn-primary">
              Browse Available Homes
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
            <a href="#contact" class="btn btn-outline">Contact Owner</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Why Choose Us Section -->
<section class="page-section">
  <div class="container">
    <div class="section-header">
      <span class="section-eyebrow">Why Choose Us</span>
      <h2 class="section-title">A Better Way to Rent Your Next Home</h2>
      <p class="section-subtitle">Designed around clarity, comfort, and responsive property care from your first visit to move-in day.</p>
    </div>

    <div class="features-grid">
      <article class="feature-card">
        <div class="feature-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <h3>Well-Maintained Homes</h3>
        <p>Every apartment, house, villa, studio, and shop undergoes thorough upkeep between tenancies so you move into a spotless space.</p>
      </article>

      <article class="feature-card">
        <div class="feature-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        </div>
        <h3>Prime Locations</h3>
        <p>Situated in safe residential neighborhoods close to transit corridors, schools, workplaces, and daily essentials.</p>
      </article>

      <article class="feature-card">
        <div class="feature-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 7h8"/><path d="M8 10.5h8"/><path d="m8 14 5.5 5"/><path d="M8 14h2.5"/><path d="M10.5 14c4 0 4-7 0-7"/></svg>
        </div>
        <h3>Affordable &amp; Clear Pricing</h3>
        <p>Upfront monthly rent and standard security deposit terms with zero hidden agency commissions or brokerage fees.</p>
      </article>

      <article class="feature-card">
        <div class="feature-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <h3>Trusted Direct Service</h3>
        <p>Communicate directly with the property owner for property viewings, lease questions, and prompt booking approvals.</p>
      </article>
    </div>
  </div>
</section>

<!-- Contact Us Section -->
<section id="contact" class="page-section section-alt">
  <div class="container">
    <div class="contact-banner">
      <div>
        <span class="section-eyebrow">Contact Us</span>
        <h2 class="section-title" style="text-align:left;">Have Questions About a Property?</h2>
        <p class="section-subtitle" style="margin-bottom:24px;">
          Reach out directly to our property owner for viewing appointments, furnishing clarifications, or lease duration requests.
        </p>
        <a href="{{ route('properties.index') }}" class="btn btn-primary">Explore Listings &amp; Book</a>
      </div>

      <div class="contact-info-list">
        <div class="contact-item">
          <div class="contact-item-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </div>
          <div>
            <h4>Property Owner</h4>
            <p>{{ $ownerInfo['name'] }}</p>
          </div>
        </div>

        <div class="contact-item">
          <div class="contact-item-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
          </div>
          <div>
            <h4>Phone</h4>
            <a href="tel:{{ preg_replace('/\s+/', '', $ownerInfo['mobile']) }}">{{ $ownerInfo['mobile'] }}</a>
          </div>
        </div>

        <div class="contact-item">
          <div class="contact-item-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          </div>
          <div>
            <h4>Email</h4>
            <a href="mailto:{{ $ownerInfo['email'] }}">{{ $ownerInfo['email'] }}</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
