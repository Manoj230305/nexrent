@extends('layouts.user')

@php
  $hasActiveFilters = $filters['q'] !== ''
      || $filters['type'] !== 'all'
      || $filters['bedrooms'] !== 'all'
      || ! empty($filters['minRent'])
      || ! empty($filters['maxRent'])
      || $filters['available_only']
      || $filters['sort'] !== 'featured';

  $listingTitle = $filters['type'] !== 'all'
      ? $filters['type'] . ' for Rent — NexRent'
      : 'Rental Properties, Homes & Shops — NexRent';

  $listingItems = $properties->take(24)->values()->map(function ($prop, $idx) {
      return [
          '@type' => 'ListItem',
          'position' => $idx + 1,
          'url' => $prop->public_url,
          'name' => $prop->name,
      ];
  })->all();

  $listingSchema = [
      '@context' => 'https://schema.org',
      '@type' => 'CollectionPage',
      'name' => $listingTitle,
      'url' => route('properties.index'),
      'description' => 'Browse ' . $totalCount . ' direct-owner rental properties including apartments, houses, villas, studios, and shops with transparent rent and zero brokerage.',
      'mainEntity' => [
          '@type' => 'ItemList',
          'numberOfItems' => $properties->total(),
          'itemListElement' => $listingItems,
      ],
  ];
@endphp

@section('title', $listingTitle)
@section('meta_description', 'Browse ' . $totalCount . ' direct-owner rental apartments, houses, villas, studios, and commercial shops. Filter by rent, type, bedrooms, and availability with zero brokerage.')
@section('canonical', route('properties.index'))
@section('robots', $hasActiveFilters ? 'noindex, follow' : 'index, follow, max-image-preview:large')
@section('page', 'properties')

@push('schema')
<script type="application/ld+json">{!! json_encode($listingSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('user/css/properties.css') }}">
@endpush

@section('content')
<!-- Banner -->
<section class="page-banner">
  <img src="{{ asset('user/assets/images/hero-cityscape.jpg') }}" alt="" class="page-banner-bg" aria-hidden="true">
  <div class="page-banner-scrim" aria-hidden="true"></div>
  <div class="container page-banner-content">
    <span class="banner-eyebrow" data-reveal="fade">Multi-Owner Marketplace &middot; {{ $totalCount }} Verified Units</span>
    <h1 data-reveal="up">Our Properties</h1>
    <p data-reveal="up" data-reveal-delay="80">Browse our complete portfolio of {{ $totalCount }} approved residential and commercial rentals across cities. Search by locality, rent, and room configuration with zero brokerage.</p>
  </div>
</section>

<!-- Search & Filter Bar -->
<section class="filter-section" aria-label="Filter Properties">
  <div class="container">
    <div class="filter-card">
      <form id="filter-form" method="GET" action="{{ route('properties.index') }}" class="filter-grid {{ $filters['type'] === 'Shops' ? 'filter-grid-no-beds' : '' }}">
        <div class="filter-search-wrap">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" name="q" id="filter-search" value="{{ $filters['q'] }}" class="filter-control" placeholder="Search by location or property name...">
        </div>

        <select name="type" id="filter-type" class="filter-control" aria-label="Filter by Property Type" onchange="if(this.value === 'Shops'){ const b = document.getElementById('filter-bedrooms'); if(b) b.disabled = true; } this.form.submit()">
          <option value="all" @selected($filters['type'] === 'all')>All Types</option>
          @foreach(\App\Http\Requests\PropertyRequest::TYPES as $t)
            <option value="{{ $t }}" @selected($filters['type'] === $t)>{{ $t }}</option>
          @endforeach
        </select>

        @if($filters['type'] !== 'Shops')
          <select name="bedrooms" id="filter-bedrooms" class="filter-control" aria-label="Filter by Bedrooms" onchange="this.form.submit()">
            <option value="all" @selected($filters['bedrooms'] === 'all')>All Bedrooms</option>
            <option value="1" @selected($filters['bedrooms'] === '1')>1 BHK</option>
            <option value="2" @selected($filters['bedrooms'] === '2')>2 BHK</option>
            <option value="3" @selected($filters['bedrooms'] === '3')>3 BHK</option>
            <option value="4+" @selected($filters['bedrooms'] === '4+')>4+ BHK</option>
          </select>
        @endif

        <input type="number" name="minRent" id="filter-min-rent" value="{{ $filters['minRent'] }}" class="filter-control" placeholder="Min Rent (₹)" min="0" step="500" aria-label="Minimum Rent">
        <input type="number" name="maxRent" id="filter-max-rent" value="{{ $filters['maxRent'] }}" class="filter-control" placeholder="Max Rent (₹)" min="0" step="500" aria-label="Maximum Rent">

        <div style="display:flex;gap:8px;">
          <button type="submit" class="btn btn-primary">Filter</button>
          <a href="{{ route('properties.index') }}" class="btn btn-outline">Reset</a>
        </div>
      </form>
    </div>
  </div>
</section>

<!-- Listings Toolbar & Grid -->
<section style="padding-bottom:72px;">
  <div class="container">
    <div class="listings-toolbar">
        <div id="results-count" class="results-summary">
          Showing <strong>{{ $properties->count() }}</strong> of <strong>{{ $properties->total() }}</strong> available properties
        </div>

      <div class="toolbar-controls">
        <label class="availability-toggle">
          <input
            type="checkbox"
            id="filter-available-only"
            name="available_only"
            value="1"
            form="filter-form"
            @checked($filters['available_only'])
            onchange="document.getElementById('filter-form').submit()"
          >
          <span>Available Only</span>
        </label>

        <div class="sort-group">
          <label for="sort-select">Sort by:</label>
          <select name="sort" id="sort-select" class="sort-select" form="filter-form" onchange="document.getElementById('filter-form').submit()">
            <option value="featured" @selected($filters['sort'] === 'featured')>Recommended</option>
            <option value="price-asc" @selected($filters['sort'] === 'price-asc')>Price: Low to High</option>
            <option value="price-desc" @selected($filters['sort'] === 'price-desc')>Price: High to Low</option>
          </select>
        </div>

        <div class="view-toggle" role="group" aria-label="Layout Toggle">
          <button type="button" id="view-grid-btn" class="view-btn active" title="Grid View" aria-label="Grid View">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
          </button>
          <button type="button" id="view-list-btn" class="view-btn" title="List View" aria-label="List View">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
          </button>
        </div>
      </div>
    </div>

    @if($properties->isNotEmpty())
      <div id="properties-grid" class="properties-grid">
        @foreach($properties as $index => $property)
          @include('user.partials.property-card', ['property' => $property, 'revealDelay' => ($index % 3) * 80])
        @endforeach
      </div>
      {{ $properties->links('partials.pagination') }}
    @else
      <div id="properties-empty-state" class="empty-state">
        <div class="empty-state-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </div>
        <h3>No Properties Match Your Filters</h3>
        <p>Try widening your monthly rent range, switching property type, or clearing your search keywords.</p>
        <a href="{{ route('properties.index') }}" class="btn btn-primary">Clear All Filters</a>
      </div>
    @endif
  </div>
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const gridEl = document.getElementById('properties-grid');
    const gridBtn = document.getElementById('view-grid-btn');
    const listBtn = document.getElementById('view-list-btn');
    if (gridEl && gridBtn && listBtn) {
      gridBtn.addEventListener('click', function () {
        gridEl.classList.remove('is-list-view');
        gridBtn.classList.add('active');
        listBtn.classList.remove('active');
      });
      listBtn.addEventListener('click', function () {
        gridEl.classList.add('is-list-view');
        listBtn.classList.add('active');
        gridBtn.classList.remove('active');
      });
    }
  });
</script>
@endpush
