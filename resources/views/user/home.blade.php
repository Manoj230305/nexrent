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
<!-- 1. Split Hero Section + Framed Media + Search Dock -->
<section class="hero-clevaro">
  <div class="container">
    <div class="hero-intro-grid">
      <div class="hero-intro-left" data-reveal="up">
        <h1 class="hero-display-title">A Better Space.<br>A Simpler Rent.</h1>
      </div>

      <div class="hero-intro-right" data-reveal="up" data-reveal-delay="80">
        <p class="hero-subtitle">
          Verified direct-owner apartments, family houses, villas, studios, and commercial spaces across cities — browse openly and book without broker friction.
        </p>

        <div class="hero-cta-row">
          <a href="{{ route('properties.index') }}" class="btn btn-primary btn-lg btn-pill">
            <span>Explore Properties</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </a>
          <a href="#why-choose-us" class="btn btn-outline btn-lg btn-pill">How It Works</a>
        </div>

        <div class="hero-trust-row">
          <div class="trust-avatars" aria-hidden="true">
            <span>SR</span>
            <span>KH</span>
            <span>MV</span>
            <span>NR</span>
          </div>
          <div class="trust-meta">
            <div class="trust-stars" aria-label="Verified platform">
              <svg viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              <svg viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              <svg viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              <svg viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              <svg viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </div>
            <span>{{ $totalProperties }}+ verified owner listings ready now</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Hero Media Visual Card -->
    <div class="hero-media-frame" data-reveal="media" data-reveal-delay="120">
      <img src="{{ asset('user/assets/images/hero-cityscape.jpg') }}" alt="Architectural showcase of NexRent residential and commercial properties" class="hero-media-img" width="1408" height="792" fetchpriority="high" decoding="async" data-parallax>
      <div class="hero-media-shade" aria-hidden="true"></div>

      <div class="hero-satisfaction-card">
        <strong>0%</strong>
        <span>Brokerage commission across all leases</span>
        <span class="eco-pill-tag">Direct Owner Verified</span>
      </div>
    </div>

    <!-- Overlapping Rental Search Console -->
    <div class="hero-search-wrapper" data-reveal="up" data-reveal-delay="160">
      <form id="home-search-form" action="{{ route('properties.index') }}" method="GET" class="hero-search-card">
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

        <button type="submit" class="btn btn-primary btn-lg btn-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <span>Search Rentals</span>
        </button>
      </form>
    </div>
  </div>
</section>

<!-- 2. Infinite Horizontal Photo & Category Ticker -->
<section class="ticker-section" aria-label="Property Categories Marquee">
  <div class="ticker-track">
    @php
      $tickerItems = [
          ['type' => 'Apartment', 'label' => 'Apartments', 'img' => 'user/assets/images/prop-apartment-1.jpg'],
          ['type' => 'House', 'label' => 'Family Houses', 'img' => 'user/assets/images/prop-house-1.jpg'],
          ['type' => 'Villa', 'label' => 'Duplex Villas', 'img' => 'user/assets/images/prop-villa-1.jpg'],
          ['type' => 'Studio', 'label' => 'Studio Suites', 'img' => 'user/assets/images/prop-apartment-2.jpg'],
          ['type' => 'Shops', 'label' => 'Commercial Shops', 'img' => 'user/assets/images/shops.jpeg'],
      ];
    @endphp
    @for($loopCopy = 0; $loopCopy < 2; $loopCopy++)
      <div class="ticker-group" @if($loopCopy === 1) aria-hidden="true" @endif>
        @foreach($tickerItems as $item)
          <a href="{{ route('properties.index', ['type' => $item['type']]) }}" class="ticker-photo-tile">
            <img src="{{ asset($item['img']) }}" alt="{{ $item['label'] }}" loading="lazy">
          </a>
          <a href="{{ route('properties.index', ['type' => $item['type']]) }}" class="ticker-word-tile">
            <span>{{ $item['label'] }}</span>
          </a>
        @endforeach
      </div>
    @endfor
  </div>
</section>

<!-- 3. Featured Rental Properties Section (Crisp White Canvas) -->
<section id="featured" class="page-section section-white">
  <div class="container">
    <div class="section-top-bar" data-reveal="up">
      <div class="section-top-copy">
        <span class="section-pill">
          <span class="section-pill-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
          </span>
          <span>Curated Listings</span>
        </span>
        <h2 class="section-title">Featured Rental Properties</h2>
        <p>Handpicked, platform-approved apartments, houses, villas, studios, and commercial units ready for move-in.</p>
      </div>
      <a href="{{ route('properties.index') }}" class="btn btn-primary btn-pill">
        <span>View All Properties</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
      </a>
    </div>

    <div id="featured-properties-grid" class="properties-grid">
      @foreach($featuredProperties as $index => $property)
        @include('user.partials.property-card', ['property' => $property, 'revealDelay' => $index * 80])
      @endforeach
    </div>
  </div>
</section>

<!-- 4. Browse by Property Category Grid (Porcelain Canvas) -->
<section id="categories" class="page-section">
  <div class="container">
    <div class="section-top-bar" data-reveal="up">
      <div class="section-top-copy">
        <span class="section-pill">
          <span class="section-pill-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
          </span>
          <span>Space Categories</span>
        </span>
        <h2 class="section-title">Rentals That Fit Your Lifestyle</h2>
        <p>Explore verified spaces across independent property owners tailored to families, professionals, and retail teams.</p>
      </div>
      <a href="{{ route('properties.index') }}" class="btn btn-outline btn-pill">Explore Full Catalog</a>
    </div>

    <div class="clevaro-services-grid">
      <a href="{{ route('properties.index', ['type' => 'Apartment']) }}" class="service-card" data-reveal="up" data-reveal-delay="0">
        <div class="service-card-img">
          <img src="{{ asset('user/assets/images/prop-apartment-1.jpg') }}" alt="Apartments for rent" loading="lazy">
        </div>
        <div class="service-card-body">
          <div class="service-title-row">
            <h3>Apartments</h3>
            <span class="service-arrow-btn" aria-hidden="true">&nearr;</span>
          </div>
          <p>Modern gated flats and multi-story city suites with covered parking and security.</p>
        </div>
      </a>

      <a href="{{ route('properties.index', ['type' => 'House']) }}" class="service-card" data-reveal="up" data-reveal-delay="70">
        <div class="service-card-img">
          <img src="{{ asset('user/assets/images/prop-house-1.jpg') }}" alt="Family houses for rent" loading="lazy">
        </div>
        <div class="service-card-body">
          <div class="service-title-row">
            <h3>Family Houses</h3>
            <span class="service-arrow-btn" aria-hidden="true">&nearr;</span>
          </div>
          <p>Spacious independent homes near schools, parks, and daily essentials.</p>
        </div>
      </a>

      <a href="{{ route('properties.index', ['type' => 'Villa']) }}" class="service-card" data-reveal="up" data-reveal-delay="140">
        <div class="service-card-img">
          <img src="{{ asset('user/assets/images/prop-villa-1.jpg') }}" alt="Duplex villas for rent" loading="lazy">
        </div>
        <div class="service-card-body">
          <div class="service-title-row">
            <h3>Duplex Villas</h3>
            <span class="service-arrow-btn" aria-hidden="true">&nearr;</span>
          </div>
          <p>Private architectural residences featuring lawns, balconies, and generous living areas.</p>
        </div>
      </a>

      <a href="{{ route('properties.index', ['type' => 'Studio']) }}" class="service-card" data-reveal="up" data-reveal-delay="0">
        <div class="service-card-img">
          <img src="{{ asset('user/assets/images/prop-apartment-2.jpg') }}" alt="Executive studio rentals" loading="lazy">
        </div>
        <div class="service-card-body">
          <div class="service-title-row">
            <h3>Studio Suites</h3>
            <span class="service-arrow-btn" aria-hidden="true">&nearr;</span>
          </div>
          <p>Smart compact units tailored for working professionals and solo tenants.</p>
        </div>
      </a>

      <a href="{{ route('properties.index', ['type' => 'Shops']) }}" class="service-card" data-reveal="up" data-reveal-delay="70">
        <div class="service-card-img">
          <img src="{{ asset('user/assets/images/shops.jpeg') }}" alt="Commercial shops for rent" loading="lazy">
        </div>
        <div class="service-card-body">
          <div class="service-title-row">
            <h3>Commercial Shops</h3>
            <span class="service-arrow-btn" aria-hidden="true">&nearr;</span>
          </div>
          <p>High-visibility retail and consulting storefronts on prime main roads.</p>
        </div>
      </a>

      <a href="{{ route('properties.index', ['available_only' => '1']) }}" class="service-card" data-reveal="up" data-reveal-delay="140">
        <div class="service-card-img">
          <img src="{{ asset('user/assets/images/prop-apartment-3.jpg') }}" alt="All available rental properties" loading="lazy">
        </div>
        <div class="service-card-body">
          <div class="service-title-row">
            <h3>Move-In Ready</h3>
            <span class="service-arrow-btn" aria-hidden="true">&nearr;</span>
          </div>
          <p>All {{ $totalProperties }}+ vacant listings verified and open for immediate booking requests.</p>
        </div>
      </a>
    </div>
  </div>
</section>

<!-- 5. Layered About Section (Soft Ice Canvas) -->
<section id="about" class="page-section section-soft">
  <div class="container">
    <div class="about-row">
      <div class="about-media-col" data-reveal="up">
        <div class="about-main-frame">
          <img src="{{ asset('user/assets/images/prop-villa-1.jpg') }}" alt="NexRent verified family residences and villas" loading="lazy" decoding="async">
        </div>
        <div class="about-inset-photo about-inset-soft" aria-hidden="true">
          <img src="{{ asset('user/assets/images/prop-apartment-1.jpg') }}" alt="" loading="lazy" decoding="async">
        </div>
        <div class="about-years-card">
          <strong>{{ $totalProperties }}+</strong>
          <span>Live Verified Listings</span>
        </div>
      </div>

      <div class="about-copy-col" data-reveal="up" data-reveal-delay="100">
        <span class="section-pill">
          <span class="section-pill-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          </span>
          <span>About NexRent</span>
        </span>
        <h2 class="section-title">We Verify Homes.<br>You Move In Easily.</h2>
        <p class="about-text">
          From compact studio suites to multi-bedroom villas and commercial storefronts, NexRent unites independent property owners into one transparent platform so finding your space feels clear, direct, and effortless.
        </p>
        <p class="about-text">
          Browse real pricing, room configurations, amenities, and neighborhood maps openly with zero login walls. Only when you click <strong>Book Now</strong> do we ask you to sign in and send your request directly to the owner.
        </p>

        <div class="about-stats-row">
          <div class="about-stat-item">
            <strong>{{ $totalProperties }}+</strong>
            <span>Available Properties</span>
          </div>
          <div class="about-stat-item">
            <strong>0%</strong>
            <span>Brokerage Fees</span>
          </div>
          <div class="about-stat-item">
            <strong>100%</strong>
            <span>Owner Verified</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 6. Editorial Bento Why Choose Us Section (Porcelain Canvas) -->
<section id="why-choose-us" class="page-section">
  <div class="container">
    <div class="section-top-bar" data-reveal="up">
      <div class="section-top-copy">
        <span class="section-pill">
          <span class="section-pill-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
          </span>
          <span>Why Choose NexRent</span>
        </span>
        <h2 class="section-title">Designed Around Trust &amp; Direct Renting</h2>
        <p>Every property connects you directly to its verified owner, backed by upfront rental terms, maps, and direct inquiry routing.</p>
      </div>
      <a href="{{ route('properties.index') }}" class="btn btn-primary btn-pill">
        <span>Explore Verified Homes</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
      </a>
    </div>

    <div class="why-bento-grid">
      <article class="why-lead-card" data-reveal="up">
        <div class="why-lead-glow" aria-hidden="true"></div>
        <div class="why-lead-top">
          <span class="why-step-pill">01 &middot; Direct Owner Network</span>
          <h3>Zero Brokerage.<br>Transparent Terms.</h3>
          <p>Browse and compare verified apartments, family houses, duplex villas, studios, and commercial units directly from approved owners with zero middleman markups.</p>
        </div>
        <div class="why-lead-footer">
          <div class="why-lead-stat">
            <strong>0%</strong>
            <span>Agency Commission</span>
          </div>
          <div class="why-lead-divider" aria-hidden="true"></div>
          <div class="why-lead-stat">
            <strong>100%</strong>
            <span>Owner Verified</span>
          </div>
        </div>
      </article>

      <div class="why-stack-col">
        <article class="why-row-card" data-reveal="up" data-reveal-delay="60">
          <span class="why-row-num">02</span>
          <div class="why-row-body">
            <h3>Multi-Owner Discovery in One Place</h3>
            <p>Search live vacancies across independent property owners by city, monthly budget, property type, and bedrooms without switching portals.</p>
          </div>
        </article>

        <article class="why-row-card" data-reveal="up" data-reveal-delay="120">
          <span class="why-row-num">03</span>
          <div class="why-row-body">
            <h3>Neighborhood Maps &amp; Full Specifications</h3>
            <p>Inspect built-up area, furnishing details, photo galleries, amenities, and interactive Google Maps previews before scheduling a visit.</p>
          </div>
        </article>

        <article class="why-row-card" data-reveal="up" data-reveal-delay="180">
          <span class="why-row-num">04</span>
          <div class="why-row-body">
            <h3>Instant Direct Booking Routing</h3>
            <p>Select your preferred move-in date and rental duration in seconds—your request routes straight to the exact owner managing the property.</p>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- 7. FAQ Accordion & Direct Contact Card (Soft Ice Canvas) -->
<section id="faq" class="page-section section-soft">
  <div class="container">
    <div class="faq-row">
      <div class="faq-left" data-reveal="up">
        <span class="section-pill">
          <span class="section-pill-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </span>
          <span>FAQ &amp; Support</span>
        </span>
        <h2 class="section-title">Everything You<br>Need to Know</h2>

        <div id="contact" class="help-contact-card help-contact-white">
          <h3>Still have questions?</h3>
          <p>Reach out directly for property visits, furnishing details, or lease duration inquiries.</p>

          <div class="help-contact-details">
            <div class="help-contact-row">
              <span class="help-contact-label">Owner Desk</span>
              <strong>{{ $ownerInfo['name'] }}</strong>
            </div>
            <div class="help-contact-row">
              <span class="help-contact-label">Phone</span>
              <a href="tel:{{ preg_replace('/\s+/', '', $ownerInfo['mobile']) }}">{{ $ownerInfo['mobile'] }}</a>
            </div>
            <div class="help-contact-row">
              <span class="help-contact-label">Email</span>
              <a href="mailto:{{ $ownerInfo['email'] }}">{{ $ownerInfo['email'] }}</a>
            </div>
          </div>

          <a href="{{ route('properties.index') }}" class="btn btn-primary btn-pill btn-block">Explore Listings &amp; Book</a>
        </div>
      </div>

      <div class="faq-accordion" data-reveal="up" data-reveal-delay="80">
        <div class="faq-item is-open">
          <button type="button" class="faq-trigger" aria-expanded="true">
            <span>Do I need to create an account just to browse properties?</span>
            <span class="faq-toggle-icon" aria-hidden="true">+</span>
          </button>
          <div class="faq-answer">
            <div class="faq-answer-inner">
              <p>No. Visitors can browse every approved property, filter by city, monthly rent, and room configuration, inspect photos, and preview neighborhood maps with zero registration. We only ask you to sign in or register when you click <strong>Book Now</strong>.</p>
            </div>
          </div>
        </div>

        <div class="faq-item">
          <button type="button" class="faq-trigger" aria-expanded="false">
            <span>Are there any brokerage or agency commissions?</span>
            <span class="faq-toggle-icon" aria-hidden="true">+</span>
          </button>
          <div class="faq-answer">
            <div class="faq-answer-inner">
              <p>Zero brokerage. Every home and commercial unit on NexRent is listed directly by its verified owner with upfront monthly rent and security deposit terms.</p>
            </div>
          </div>
        </div>

        <div class="faq-item">
          <button type="button" class="faq-trigger" aria-expanded="false">
            <span>How does multi-owner booking routing work?</span>
            <span class="faq-toggle-icon" aria-hidden="true">+</span>
          </button>
          <div class="faq-answer">
            <div class="faq-answer-inner">
              <p>Even though all approved listings appear in one unified marketplace, the system automatically maps each booking request strictly to the actual owner of the property you selected for review and confirmation.</p>
            </div>
          </div>
        </div>

        <div class="faq-item">
          <button type="button" class="faq-trigger" aria-expanded="false">
            <span>Is any online payment required when submitting a booking request?</span>
            <span class="faq-toggle-icon" aria-hidden="true">+</span>
          </button>
          <div class="faq-answer">
            <div class="faq-answer-inner">
              <p>No online payment is charged on booking submission. Your request records your move-in date and preferred duration so the property owner can confirm availability and schedule your move-in directly.</p>
            </div>
          </div>
        </div>

        <div class="faq-item">
          <button type="button" class="faq-trigger" aria-expanded="false">
            <span>Can independent property owners join NexRent?</span>
            <span class="faq-toggle-icon" aria-hidden="true">+</span>
          </button>
          <div class="faq-answer">
            <div class="faq-answer-inner">
              <p>Yes. Independent owners can register via the Owner Portal, undergo NexGenDev platform verification, and manage their own properties, tenants, rent records, and booking approvals from an isolated Owner Admin workspace.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 8. Final Ring Conversion CTA (Porcelain Canvas Flowing into Midnight Navy Footer) -->
<section class="final-cta-section">
  <div class="final-cta-ring final-cta-ring-tl" aria-hidden="true"></div>
  <div class="final-cta-ring final-cta-ring-br" aria-hidden="true"></div>
  <div class="container">
    <div class="final-cta-content" data-reveal="up">
      <span class="section-pill">
        <span class="section-pill-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </span>
        <span>Ready to Move</span>
      </span>
      <h2>Ready for Your Next Home?</h2>
      <p>Explore verified apartments, villas, family houses, and retail spaces across approved owners today.</p>
      <div class="final-cta-actions">
        <a href="{{ route('properties.index') }}" class="btn btn-primary btn-lg btn-pill">Browse Available Listings</a>
        <a href="{{ route('register') }}" class="btn btn-outline btn-lg btn-pill">Create Customer Account</a>
      </div>
    </div>
  </div>
</section>
@endsection
