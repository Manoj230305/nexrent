@extends('layouts.user')

@section('title', 'NexRent — Direct-Owner Homes, Apartments & Shops for Rent')
@section('meta_description', 'Explore ' . $totalProperties . '+ direct-owner rental apartments, houses, villas, studios, and commercial shops with transparent monthly rent and zero brokerage at NexRent.')
@section('canonical', route('home'))
@section('og_image', asset('user/assets/images/hero-cityscape.jpg'))
@section('og_image_alt', 'Modern residential rental properties managed across NexRent')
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
              'image' => asset('user/assets/images/hero-cityscape.jpg'),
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
<!-- Architectural Hero Stage -->
<section class="hero-stage" aria-label="NexRent Hero Showcase">
  <div class="hero-frame">
    <img src="{{ asset('user/assets/images/hero-cityscape.jpg') }}" alt="Architectural 3D view of NexRent verified residential and commercial rental neighborhoods" class="hero-canvas-img" width="1408" height="792" fetchpriority="high" decoding="async" data-parallax>
    <div class="hero-canvas-scrim" aria-hidden="true"></div>
    <div class="hero-hairline" aria-hidden="true"></div>

    <!-- Top Bar inside Hero Frame -->
    <!-- <div class="hero-top-bar">
      <div class="hero-eyebrow-pill" data-reveal="fade">
        <span class="pulse-dot" aria-hidden="true"></span>
        <span>Multi-Owner Network &middot; {{ $totalProperties }}+ Verified Homes Live</span>
      </div>
    </div> -->

    <!-- Main Editorial Headline -->
    <div class="hero-bottom-grid hero-bottom-single">
      <div class="hero-headline-block" data-reveal="up">
        <h1 class="hero-display-title">Smart Living in<br>Verified Rentals</h1>
        <p class="hero-lead-copy">Direct-owner apartments, villas, family homes, and commercial spaces curated across cities with zero brokerage.</p>
        <div class="hero-action-cluster">
          <a href="{{ route('properties.index') }}" class="hero-pill-cta">
            <span class="cta-arrow-circle" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
            </span>
            <span class="cta-pill-label">Explore verified rentals</span>
          </a>
          <a href="#how-it-works" class="hero-ghost-link">How booking works</a>
        </div>
      </div>
    </div>

    <!-- Integrated Glassmorphism Rental Search Console -->
    <div class="hero-search-dock" data-reveal="up" data-reveal-delay="180">
      <form id="home-search-form" action="{{ route('properties.index') }}" method="GET" class="hero-search-glass">
        <div class="search-field">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <input type="text" name="q" id="home-search-query" placeholder="Search city, locality, or property name...">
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
            <option value="">Any Max Budget</option>
            <option value="10000">Up to ₹10,000 / mo</option>
            <option value="15000">Up to ₹15,000 / mo</option>
            <option value="20000">Up to ₹20,000 / mo</option>
            <option value="25000">Up to ₹25,000 / mo</option>
            <option value="35000">Up to ₹35,000 / mo</option>
          </select>
        </div>

        <button type="submit" class="btn btn-primary btn-lg hero-search-btn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <span>Search Rentals</span>
        </button>
      </form>

      <div class="hero-quick-tags" aria-label="Popular search filters">
        <span class="quick-tags-label">Quick filters:</span>
        <a href="{{ route('properties.index', ['type' => 'Apartment']) }}" class="quick-filter-chip">Apartments</a>
        <a href="{{ route('properties.index', ['type' => 'Villa']) }}" class="quick-filter-chip">Villas</a>
        <a href="{{ route('properties.index', ['type' => 'House']) }}" class="quick-filter-chip">Family Houses</a>
        <a href="{{ route('properties.index', ['type' => 'Studio']) }}" class="quick-filter-chip">Studios</a>
        <a href="{{ route('properties.index', ['type' => 'Shops']) }}" class="quick-filter-chip">Commercial Shops</a>
        <a href="{{ route('properties.index', ['maxRent' => '15000']) }}" class="quick-filter-chip">Under ₹15,000/mo</a>
      </div>
    </div>
  </div>
</section>

<!-- Architectural Category & Metric Strip -->
<section class="category-strip-section">
  <div class="container">
    <div class="category-rail" data-reveal="up">
      <a href="{{ route('properties.index', ['type' => 'Apartment']) }}" class="category-tile">
        <div class="category-tile-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M8 10h.01"/><path d="M16 10h.01"/><path d="M8 14h.01"/><path d="M16 14h.01"/></svg>
        </div>
        <div>
          <strong>Apartments</strong>
          <span>Modern gated &amp; city flats</span>
        </div>
        <span class="category-arrow" aria-hidden="true">&nearr;</span>
      </a>

      <a href="{{ route('properties.index', ['type' => 'House']) }}" class="category-tile">
        <div class="category-tile-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21V13h6v8"/></svg>
        </div>
        <div>
          <strong>Houses</strong>
          <span>Independent family residences</span>
        </div>
        <span class="category-arrow" aria-hidden="true">&nearr;</span>
      </a>

      <a href="{{ route('properties.index', ['type' => 'Villa']) }}" class="category-tile">
        <div class="category-tile-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M2 22h20"/><path d="M4 22V9l6-4 6 4v13"/><path d="M16 13h4v9"/><path d="M8 15h4v7"/></svg>
        </div>
        <div>
          <strong>Villas</strong>
          <span>Spacious duplexes &amp; lawns</span>
        </div>
        <span class="category-arrow" aria-hidden="true">&nearr;</span>
      </a>

      <a href="{{ route('properties.index', ['type' => 'Studio']) }}" class="category-tile">
        <div class="category-tile-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 12h18"/><path d="M12 4v8"/></svg>
        </div>
        <div>
          <strong>Studios</strong>
          <span>Compact executive suites</span>
        </div>
        <span class="category-arrow" aria-hidden="true">&nearr;</span>
      </a>

      <a href="{{ route('properties.index', ['type' => 'Shops']) }}" class="category-tile">
        <div class="category-tile-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/></svg>
        </div>
        <div>
          <strong>Commercial Shops</strong>
          <span>Prime frontage retail units</span>
        </div>
        <span class="category-arrow" aria-hidden="true">&nearr;</span>
      </a>
    </div>
  </div>
</section>

<!-- Featured Properties Section -->
<section id="featured" class="page-section">
  <div class="container">
    <div class="section-header-split" data-reveal="up">
      <div>
        <span class="section-eyebrow">Curated Portfolio</span>
        <h2 class="section-title">Featured Rental Properties</h2>
        <p class="section-subtitle">Approved, inspectable listings from verified property owners ready for immediate move-in.</p>
      </div>
      <a href="{{ route('properties.index') }}" class="btn btn-outline btn-pill">
        View All {{ $totalProperties }}+ Listings
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
      </a>
    </div>

    <div id="featured-properties-grid" class="properties-grid">
      @foreach($featuredProperties as $index => $property)
        @include('user.partials.property-card', ['property' => $property, 'revealDelay' => $index * 90])
      @endforeach
    </div>
  </div>
</section>

<!-- About Us Section -->
<section id="about" class="page-section section-alt">
  <div class="container">
    <div class="about-editorial-grid">
      <div class="about-editorial-copy" data-reveal="up">
        <span class="editorial-kicker">Direct Owner Architecture</span>
        <h2 class="section-title">Considered Urban Renting Without Broker Friction</h2>
        <p class="about-lead">
          NexRent unifies verified independent property owners into one curated destination. From sunlit studios and family residences to duplex villas and commercial storefronts, every listing connects you directly to the owner.
        </p>
        <p class="about-sub">
          Explore real pricing, room specs, photos, and amenities openly with zero login walls. Only when you click <strong>Book Now</strong> do we ask you to sign in and send your move-in request.
        </p>

        <div class="about-pillars">
          <div class="about-pillar-item">
            <strong>Transparent Monthly Rent</strong>
            <span>Clear security deposits and rent terms published upfront.</span>
          </div>
          <div class="about-pillar-item">
            <strong>Direct Owner Communication</strong>
            <span>Inquiries route straight to the verified property owner.</span>
          </div>
          <div class="about-pillar-item">
            <strong>Verified &amp; Inspected Homes</strong>
            <span>Every active owner and listing passes platform verification.</span>
          </div>
          <div class="about-pillar-item">
            <strong>Zero Brokerage Commission</strong>
            <span>Book residential or commercial spaces with zero agency fees.</span>
          </div>
        </div>

        <div class="about-actions">
          <a href="{{ route('properties.index') }}" class="btn btn-primary btn-pill">
            Browse Available Homes
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
          </a>
          <a href="#contact" class="btn btn-outline btn-pill">Contact Owner</a>
        </div>
      </div>

      <div class="about-visual-stack" data-reveal="up" data-reveal-delay="120">
        <div class="about-main-photo">
          <img src="{{ asset('user/assets/images/prop-villa-1.jpg') }}" alt="NexRent architectural residential property" loading="lazy" decoding="async">
          <div class="about-media-scrim" aria-hidden="true"></div>
        </div>
        <div class="about-accent-photo" aria-hidden="true">
          <img src="{{ asset('user/assets/images/prop-apartment-1.jpg') }}" alt="" loading="lazy" decoding="async">
        </div>
        <div class="about-float-metrics">
          <div class="about-stat">
            <strong>0% Brokerage</strong>
            <span>Direct Owner Lease</span>
          </div>
          <div class="about-stat-divider" aria-hidden="true"></div>
          <div class="about-stat">
            <strong>{{ $totalProperties }}+ Live Homes</strong>
            <span>Ready for Move-In</span>
          </div>
          <div class="about-stat-divider" aria-hidden="true"></div>
          <div class="about-stat">
            <strong>100% Verified</strong>
            <span>Approved Owners</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- How Renting Works / Why Choose NexRent -->
<section id="how-it-works" class="page-section">
  <div class="container">
    <div class="section-header" data-reveal="up">
      <span class="section-eyebrow">Why Choose NexRent</span>
      <h2 class="section-title">Designed for Effortless Move-Ins</h2>
      <p class="section-subtitle">Four refined steps connecting renters directly with verified property owners across every neighborhood.</p>
    </div>

    <div class="features-grid">
      <article class="feature-card" data-reveal="up" data-reveal-delay="0">
        <div class="feature-card-top">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          </div>
          <span class="feature-step">01</span>
        </div>
        <h3>Multi-Owner Discovery</h3>
        <p>Filter live properties from every verified owner in one unified catalog by locality, budget, type, and bedrooms.</p>
      </article>

      <article class="feature-card" data-reveal="up" data-reveal-delay="90">
        <div class="feature-card-top">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          </div>
          <span class="feature-step">02</span>
        </div>
        <h3>Approved &amp; Verified</h3>
        <p>Every property owner and public listing goes through platform verification so photos, rent, and ownership details are reliable.</p>
      </article>

      <article class="feature-card" data-reveal="up" data-reveal-delay="180">
        <div class="feature-card-top">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 7h8"/><path d="M8 10.5h8"/><path d="m8 14 5.5 5"/><path d="M8 14h2.5"/><path d="M10.5 14c4 0 4-7 0-7"/></svg>
          </div>
          <span class="feature-step">03</span>
        </div>
        <h3>Zero Brokerage Fee</h3>
        <p>Transparent monthly rent and clear security deposit terms upfront without hidden agency fees or middleman markups.</p>
      </article>

      <article class="feature-card" data-reveal="up" data-reveal-delay="270">
        <div class="feature-card-top">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          </div>
          <span class="feature-step">04</span>
        </div>
        <h3>Direct Booking Routing</h3>
        <p>Submit your preferred move-in date once and receive direct confirmation from the exact owner managing your chosen home.</p>
      </article>
    </div>
  </div>
</section>

<!-- Contact Us Banner -->
<section id="contact" class="page-section section-alt">
  <div class="container">
    <div class="contact-banner" data-reveal="up">
      <div class="contact-banner-lead">
        <span class="section-eyebrow" style="background:rgba(255,255,255,0.14);color:#e2e8f0;border:1px solid rgba(255,255,255,0.18);">Direct Concierge</span>
        <h2>Have Questions About a Property?</h2>
        <p>
          Reach out directly for viewing schedules, furnishing clarifications, or long-term commercial and residential leases.
        </p>
        <div class="contact-cta-row">
          <a href="{{ route('properties.index') }}" class="btn btn-sand btn-pill">Explore Listings &amp; Book</a>
          <a href="{{ route('admin.register') }}" class="btn btn-dark-ghost btn-pill">List Your Property</a>
        </div>
      </div>

      <div class="contact-info-list">
        <div class="contact-item">
          <div class="contact-item-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </div>
          <div>
            <h4>Platform Support / Owner</h4>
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
