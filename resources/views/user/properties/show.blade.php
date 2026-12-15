@extends('layouts.user')

@php
  $images = $property->images;
  $imageUrls = $images->isNotEmpty()
      ? $images->pluck('url')->values()->all()
      : [$property->primary_image_url];
  $isAvailable = $property->isAvailable();

  $specBits = [$property->type];
  if ($property->type !== 'Shops' && $property->bedrooms > 0) {
      $specBits[] = $property->bedrooms . ' BHK';
  }
  if ($property->area_sqft) {
      $specBits[] = $property->area_sqft . ' sq.ft';
  }

  $metaDesc = \Illuminate\Support\Str::limit(
      trim(sprintf(
          '%s (%s) in %s for ₹%s/month rent, ₹%s deposit. %s',
          $property->name,
          implode(', ', $specBits),
          $property->location,
          number_format($property->monthly_rent, 0),
          number_format($property->security_deposit, 0),
          strip_tags((string) $property->description)
      )),
      158
  );

  $schemaType = match ($property->type) {
      'Apartment', 'Studio' => 'Apartment',
      'House', 'Villa' => 'SingleFamilyResidence',
      default => 'Place',
  };

  $listingEntity = [
      '@type' => $schemaType,
      'name' => $property->name,
      'description' => strip_tags((string) $property->description),
      'url' => $property->public_url,
      'image' => $imageUrls,
      'address' => [
          '@type' => 'PostalAddress',
          'streetAddress' => $property->address,
          'addressLocality' => $property->location,
          'addressCountry' => 'IN',
      ],
      'offers' => [
          '@type' => 'Offer',
          'price' => $property->monthly_rent,
          'priceCurrency' => 'INR',
          'availability' => $isAvailable ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
          'url' => $property->public_url,
      ],
  ];

  if ($property->type !== 'Shops' && $property->bedrooms > 0) {
      $listingEntity['numberOfBedrooms'] = $property->bedrooms;
  }
  if ($property->bathrooms > 0) {
      $listingEntity['numberOfBathroomsTotal'] = $property->bathrooms;
  }
  if ($property->area_sqft) {
      $listingEntity['floorSize'] = [
          '@type' => 'QuantitativeValue',
          'value' => $property->area_sqft,
          'unitCode' => 'FTK',
      ];
  }

  $propertySchema = [
      '@context' => 'https://schema.org',
      '@graph' => [
          [
              '@type' => 'BreadcrumbList',
              'itemListElement' => [
                  [
                      '@type' => 'ListItem',
                      'position' => 1,
                      'name' => 'Home',
                      'item' => route('home'),
                  ],
                  [
                      '@type' => 'ListItem',
                      'position' => 2,
                      'name' => 'Properties',
                      'item' => route('properties.index'),
                  ],
                  [
                      '@type' => 'ListItem',
                      'position' => 3,
                      'name' => $property->name,
                      'item' => $property->public_url,
                  ],
              ],
          ],
          $listingEntity,
      ],
  ];
@endphp

@section('title', $property->name . ' in ' . $property->location . ' — ₹' . number_format($property->monthly_rent, 0) . '/mo | NexRent')
@section('meta_description', $metaDesc)
@section('canonical', $property->public_url)
@section('og_type', 'product')
@section('og_image', $imageUrls[0])
@section('og_image_alt', $property->name . ' in ' . $property->location)
@section('page', 'details')

@push('styles')
  <link rel="stylesheet" href="{{ asset('user/css/properties.css') }}">
@endpush

@push('schema')
<script type="application/ld+json">{!! json_encode($propertySchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')

<div class="breadcrumb-bar">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('home') }}">Home</a>
      <span>/</span>
      <a href="{{ route('properties.index') }}">Properties</a>
      <span>/</span>
      <span class="current">{{ $property->name }}</span>
    </nav>
  </div>
</div>

<div class="container details-layout">
  <div>
    <div class="gallery-card" data-reveal="up">
      <div class="gallery-main">
        <img id="gallery-active-img" src="{{ $imageUrls[0] }}" alt="{{ $property->name }} — {{ $property->type }} in {{ $property->location }}" fetchpriority="high" decoding="async">
        @if(count($imageUrls) > 1)
          <button type="button" id="gallery-prev-btn" class="gallery-nav-btn prev" aria-label="Previous image">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
          </button>
          <button type="button" id="gallery-next-btn" class="gallery-nav-btn next" aria-label="Next image">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
          </button>
        @endif
        <span id="gallery-counter" class="gallery-counter">1 / {{ count($imageUrls) }}</span>
      </div>
      <div class="gallery-thumbs">
        @foreach($imageUrls as $index => $url)
          <button type="button" class="gallery-thumb {{ $index === 0 ? 'active' : '' }}" data-img-index="{{ $index }}" aria-label="View photo {{ $index + 1 }}">
            <img src="{{ $url }}" alt="{{ $property->name }} photo {{ $index + 1 }}" loading="lazy" decoding="async">
          </button>
        @endforeach
      </div>
    </div>

    <div class="details-card" data-reveal="up" data-reveal-delay="80">
      <h2>About This Property</h2>
      <p class="details-description">{{ $property->description }}</p>
    </div>

    <div class="details-card" data-reveal="up" data-reveal-delay="110">
      <h2>Property Specifications</h2>
      <div class="details-specs-grid">
        <div class="spec-box">
          <span class="spec-box-label">Property Type</span>
          <span class="spec-box-value">{{ $property->type }}</span>
        </div>
        <div class="spec-box">
          <span class="spec-box-label">Built-up Area</span>
          <span class="spec-box-value">{{ $property->area_sqft ? $property->area_sqft . ' sq.ft' : 'Standard' }}</span>
        </div>
        @if($property->type !== 'Shops')
          <div class="spec-box">
            <span class="spec-box-label">Bedrooms</span>
            <span class="spec-box-value">{{ $property->bedrooms }} {{ $property->bedrooms === 1 ? 'Bedroom' : 'Bedrooms' }}</span>
          </div>
        @endif
        <div class="spec-box">
          <span class="spec-box-label">Bathrooms</span>
          <span class="spec-box-value">{{ $property->bathrooms }} {{ $property->bathrooms === 1 ? 'Bathroom' : 'Bathrooms' }}</span>
        </div>
      </div>

      @if($property->furnishing)
        <div class="spec-box" style="margin-top:12px;">
          <span class="spec-box-label">Furnishing Details</span>
          <span class="spec-box-value" style="font-weight:600;font-size:0.92rem;">{{ $property->furnishing }}</span>
        </div>
      @endif
    </div>

    <div class="details-card" data-reveal="up" data-reveal-delay="140">
      <h2>Available Amenities</h2>
      <div class="amenities-grid">
        @forelse(($property->amenities ?? []) as $amenity)
          <div class="amenity-pill">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            <span>{{ $amenity }}</span>
          </div>
        @empty
          <p style="color:var(--text-muted);">No amenities listed.</p>
        @endforelse
      </div>
    </div>
  </div>

  <aside class="booking-sidebar-card" data-reveal="up" data-reveal-delay="100">
    <span class="availability-badge {{ $isAvailable ? 'badge-available' : 'badge-unavailable' }}" style="position:static;display:inline-block;margin-bottom:12px;">
      {{ $isAvailable ? 'Available for Immediate Move-in' : 'Currently Unavailable / Leased' }}
    </span>

    <h1 class="details-title">{{ $property->name }}</h1>
    <div class="details-address">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
      <span>{{ $property->address }}</span>
    </div>

    <div class="price-highlight-box">
      <div class="price-main">₹{{ number_format($property->monthly_rent, 0) }} <span>/ month</span></div>
      <div class="deposit-tag">Deposit: ₹{{ number_format($property->security_deposit, 0) }}</div>
    </div>

    @php
      $mapQuery = trim($property->address ?: ($property->name . ', ' . $property->location));
      $mapsOpenUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($mapQuery);
      $mapsEmbedUrl = 'https://maps.google.com/maps?q=' . urlencode($mapQuery) . '&t=&z=15&ie=UTF8&iwloc=&output=embed';
    @endphp
    <div class="sidebar-map-box">
      <div class="sidebar-map-header">
        <div>
          <span class="sidebar-map-label">Neighborhood Map</span>
          <div class="sidebar-map-loc">{{ $property->location }}</div>
        </div>
        <a href="{{ $mapsOpenUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm btn-pill">
          Open in Maps
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
        </a>
      </div>
      <div class="sidebar-map-frame">
        <iframe
          title="Map showing {{ $property->name }} in {{ $property->location }}"
          src="{{ $mapsEmbedUrl }}"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
          allowfullscreen>
        </iframe>
      </div>
    </div>

    @if($isAvailable)
      @php
        $bookUrl = auth()->check() && auth()->user()->isCustomer()
          ? route('booking.create', $property)
          : route('login', ['propertyId' => $property->id]);
      @endphp
      <a href="{{ $bookUrl }}" id="book-now-btn" class="btn btn-primary btn-lg btn-block">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        Book Now
      </a>
    @else
      <button type="button" class="btn btn-outline btn-lg btn-block is-disabled" disabled>Currently Unavailable</button>
      <p style="font-size:0.84rem;color:var(--text-muted);text-align:center;margin-top:8px;">
        This property is currently leased. <a href="{{ route('properties.index') }}" class="text-link">Browse available homes</a>
      </p>
    @endif

    @php
      $publicOwner = $property->public_owner_contact;
    @endphp
    <div class="owner-contact-box">
      <h3>Owner Contact Information</h3>
      <div class="owner-contact-list">
        <div>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <span>{{ $publicOwner['business_name'] }} ({{ $publicOwner['name'] }})</span>
        </div>
        @if($publicOwner['phone'])
          <div>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            <a href="tel:{{ preg_replace('/\s+/', '', $publicOwner['phone']) }}">{{ $publicOwner['phone'] }}</a>
          </div>
        @endif
        @if($publicOwner['email'])
          <div>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            <a href="mailto:{{ $publicOwner['email'] }}">{{ $publicOwner['email'] }}</a>
          </div>
        @endif
      </div>
    </div>
  </aside>
</div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const images = @json($imageUrls);
    if (!images.length) return;

    let currentIndex = 0;
    const activeImg = document.getElementById('gallery-active-img');
    const counterEl = document.getElementById('gallery-counter');
    const thumbBtns = document.querySelectorAll('.gallery-thumb');
    const prevBtn = document.getElementById('gallery-prev-btn');
    const nextBtn = document.getElementById('gallery-next-btn');

    function setGalleryImage(idx) {
      currentIndex = (idx + images.length) % images.length;
      if (activeImg) activeImg.src = images[currentIndex];
      if (counterEl) counterEl.textContent = (currentIndex + 1) + ' / ' + images.length;
      thumbBtns.forEach(function (btn, i) {
        btn.classList.toggle('active', i === currentIndex);
      });
    }

    if (prevBtn) prevBtn.addEventListener('click', () => setGalleryImage(currentIndex - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => setGalleryImage(currentIndex + 1));
    thumbBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        setGalleryImage(Number(btn.getAttribute('data-img-index')));
      });
    });
  });
</script>
@endpush
