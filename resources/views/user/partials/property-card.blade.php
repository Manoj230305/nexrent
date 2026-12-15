@php
  $isAvailable = $property->isAvailable();
  $bedLabel = $property->bedrooms === 1 ? '1 Bed' : $property->bedrooms . ' Beds';
  $bathLabel = $property->bathrooms === 1 ? '1 Bath' : $property->bathrooms . ' Baths';
  $revealDelay = $revealDelay ?? 0;
@endphp
<article class="property-card" data-property-id="{{ $property->id }}" data-reveal="up" data-reveal-delay="{{ $revealDelay }}">
  <div class="property-media">
    <img src="{{ $property->primary_image_url }}" alt="{{ $property->name }} — {{ $property->type }} in {{ $property->location }}" loading="lazy" decoding="async">
    <div class="property-media-scrim" aria-hidden="true"></div>
    <span class="availability-badge {{ $isAvailable ? 'badge-available' : 'badge-unavailable' }}">
      <span class="badge-dot" aria-hidden="true"></span>
      {{ $isAvailable ? 'Available' : 'Unavailable' }}
    </span>
    <span class="property-type-tag">{{ $property->type }}</span>
  </div>
  <div class="property-body">
    <div class="property-owner-chip">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg>
      <span>{{ $property->public_owner_contact['business_name'] }}</span>
    </div>
    <h3 class="property-title">{{ $property->name }}</h3>
    <div class="property-location">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
      <span>{{ $property->location }}</span>
    </div>
    <div class="property-price">
      ₹{{ number_format($property->monthly_rent, 0) }} <span>/ month</span>
    </div>
    <div class="property-specs">
      @if($property->type !== 'Shops')
        <span class="spec-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>
          {{ $bedLabel }}
        </span>
      @elseif($property->area_sqft)
        <span class="spec-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
          {{ $property->area_sqft }} sq.ft
        </span>
      @endif
      @if($property->bathrooms > 0)
        <span class="spec-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/><line x1="10" x2="8" y1="5" y2="7"/><line x1="2" x2="22" y1="12" y2="12"/></svg>
          {{ $bathLabel }}
        </span>
      @endif
      <span class="spec-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        {{ $property->type }}
      </span>
    </div>
    <a href="{{ $property->public_url }}" class="btn btn-primary btn-block property-cta-btn">
      <span>View Details</span>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
    </a>
  </div>
</article>
