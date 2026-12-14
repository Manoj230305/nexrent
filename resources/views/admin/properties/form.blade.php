@extends('layouts.admin')

@php $isEdit = (bool) $property; @endphp

@section('title', ($isEdit ? 'Edit Property' : 'Add Property') . ' — NexRent Admin Portal')
@section('page', 'properties')
@section('page_title', $isEdit ? 'Edit Property' : 'Add Property')
@section('breadcrumb', 'NexRent / Property Management / ' . ($isEdit ? 'Edit' : 'Add'))

@section('content')
<div class="page-header">
  <div>
    <h2>{{ $isEdit ? 'Edit Property: ' . $property->name : 'Add New Property' }}</h2>
    <p>{{ $isEdit ? 'Update property specifications, pricing, amenities, and preview media.' : 'Configure property details, rental pricing, amenities, and preview media.' }}</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Back to Properties</a>
  </div>
</div>

<form
  method="POST"
  action="{{ $isEdit ? route('admin.properties.update', $property) : route('admin.properties.store') }}"
  enctype="multipart/form-data"
  id="propertyForm"
  novalidate
>
  @csrf
  @if($isEdit)
    @method('PUT')
  @endif

  <div class="form-workspace-grid">
    <!-- Left Column: Specifications, Description & Amenities -->
    <div class="form-workspace-col">
      <section class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Property Specifications</h3>
            <p class="card-subtitle">Core details, location, and room configuration</p>
          </div>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label for="propName" class="form-label">Property Name <span class="required-star">*</span></label>
              <input type="text" id="propName" name="name" value="{{ old('name', $property?->name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Modern 2 BHK Apartment" required />
              @error('name')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="propType" class="form-label">Property Type <span class="required-star">*</span></label>
              <select id="propType" name="type" class="form-control @error('type') is-invalid @enderror" required>
                <option value="">Select property type...</option>
                @foreach($types as $type)
                  <option value="{{ $type }}" @selected(old('type', $property?->type) === $type)>{{ $type }}</option>
                @endforeach
              </select>
              @error('type')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="propLocation" class="form-label">Location (Area &amp; City) <span class="required-star">*</span></label>
              <input type="text" id="propLocation" name="location" value="{{ old('location', $property?->location) }}" class="form-control @error('location') is-invalid @enderror" placeholder="e.g. Anna Nagar, Madurai" required />
              @error('location')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="propStatus" class="form-label">Availability Status <span class="required-star">*</span></label>
              <select id="propStatus" name="status" class="form-control @error('status') is-invalid @enderror" required>
                <option value="Available" @selected(old('status', $property?->status ?? 'Available') === 'Available')>Available</option>
                <option value="Rented" @selected(old('status', $property?->status) === 'Rented')>Rented</option>
              </select>
              @error('status')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group full-width">
              <label for="propAddress" class="form-label">Full Address <span class="required-star">*</span></label>
              <input type="text" id="propAddress" name="address" value="{{ old('address', $property?->address) }}" class="form-control @error('address') is-invalid @enderror" placeholder="Flat/House No., Street Name, Locality, City &amp; PIN" required />
              @error('address')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group" id="propBedroomsGroup">
              <label for="propBedrooms" class="form-label">Bedrooms <span class="required-star">*</span></label>
              <input type="number" id="propBedrooms" name="bedrooms" value="{{ old('bedrooms', $property?->bedrooms ?? 2) }}" class="form-control @error('bedrooms') is-invalid @enderror" min="0" max="15" required />
              @error('bedrooms')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="propBathrooms" class="form-label">Bathrooms <span class="required-star">*</span></label>
              <input type="number" id="propBathrooms" name="bathrooms" value="{{ old('bathrooms', $property?->bathrooms ?? 2) }}" class="form-control @error('bathrooms') is-invalid @enderror" min="0" max="15" required />
              @error('bathrooms')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="propAreaSqFt" class="form-label">Built-up Area (sq.ft)</label>
              <input type="number" id="propAreaSqFt" name="area_sqft" value="{{ old('area_sqft', $property?->area_sqft) }}" class="form-control @error('area_sqft') is-invalid @enderror" min="100" placeholder="e.g. 1200" />
              @error('area_sqft')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="propFurnishing" class="form-label">Furnishing Details</label>
              <input type="text" id="propFurnishing" name="furnishing" value="{{ old('furnishing', $property?->furnishing) }}" class="form-control @error('furnishing') is-invalid @enderror" placeholder="e.g. Semi-Furnished (Wardrobes, Modular Kitchen)" />
              @error('furnishing')<div class="form-error">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Description &amp; Amenities</h3>
            <p class="card-subtitle">Highlights displayed on the public property listing</p>
          </div>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group full-width">
              <label for="propDescription" class="form-label">Description <span class="required-star">*</span></label>
              <textarea id="propDescription" name="description" class="form-control @error('description') is-invalid @enderror" placeholder="Describe layout, ventilation, nearby landmarks, and parking details..." required>{{ old('description', $property?->description) }}</textarea>
              @error('description')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group full-width">
              <span class="form-label">Amenities</span>
              @php
                $selectedAmenities = old('amenities', $property?->amenities ?? ['Covered Parking', '24/7 Water Supply']);
              @endphp
              <div class="amenities-grid">
                @foreach($amenityOptions as $amenity)
                  <label class="amenity-chip">
                    <input type="checkbox" name="amenities[]" value="{{ $amenity }}" @checked(in_array($amenity, $selectedAmenities ?? [])) />
                    <span>{{ $amenity }}</span>
                  </label>
                @endforeach
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- Right Column: Pricing, Featured Toggle & Images -->
    <div class="form-workspace-col">
      <section class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Pricing &amp; Visibility</h3>
            <p class="card-subtitle">Monthly rent terms and home page placement</p>
          </div>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label for="propRent" class="form-label">Monthly Rent (₹) <span class="required-star">*</span></label>
              <input type="number" id="propRent" name="monthly_rent" value="{{ old('monthly_rent', $property?->monthly_rent) }}" class="form-control @error('monthly_rent') is-invalid @enderror" min="500" step="100" placeholder="e.g. 14000" required />
              @error('monthly_rent')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="propDeposit" class="form-label">Security Deposit (₹) <span class="required-star">*</span></label>
              <input type="number" id="propDeposit" name="security_deposit" value="{{ old('security_deposit', $property?->security_deposit) }}" class="form-control @error('security_deposit') is-invalid @enderror" min="0" step="500" placeholder="e.g. 28000" required />
              @error('security_deposit')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group full-width">
              <label class="toggle-field-card" for="propFeaturedToggle">
                <div>
                  <span class="toggle-field-title">Feature on User Portal</span>
                  <span class="toggle-field-sub">Show this property on the home page showcase</span>
                </div>
                <span class="toggle-switch">
                  <input type="checkbox" id="propFeaturedToggle" name="is_featured" value="1" @checked(old('is_featured', $property?->is_featured)) />
                  <span class="toggle-slider" aria-hidden="true"></span>
                </span>
              </label>
            </div>

            @if(\App\Models\PlatformSetting::requireListingApproval())
              <div class="form-group full-width">
                <div class="demo-notice" style="margin:0;padding:10px 14px;font-size:0.83rem;">
                  @if($property && $property->listing_status === 'approved')
                    <span><strong>Approved Listing:</strong> This property is approved by Super Admin and visible when Available.</span>
                  @elseif($property && $property->listing_status === 'rejected')
                    <span><strong>Rejected by Super Admin:</strong> {{ $property->listing_rejection_reason ?: 'Update details and save to resubmit for approval.' }}</span>
                  @else
                    <span><strong>Super Admin Approval Required:</strong> New listings remain pending until approved by Super Admin before appearing on the User Portal.</span>
                  @endif
                </div>
              </div>
            @endif
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Property Images</h3>
            <p class="card-subtitle">Upload photos or pick a built-in sample</p>
          </div>
        </div>
        <div class="card-body">
          @php
            $activePreset = old('preset_image', $isEdit ? '' : $presetImages[0]['path']);
          @endphp
          <input type="hidden" name="preset_image" id="presetImageInput" value="{{ $activePreset }}" />

          <div class="image-upload-stack">
            <div class="image-preview-banner">
              <img id="propImagePreview" src="{{ $property ? $property->primary_image_url : asset($activePreset) }}" alt="Property preview" />
            </div>

            <div>
              <label for="propImageFile" class="form-label" style="display:block;margin-bottom:6px;">Upload Custom Photos</label>
              <input type="file" id="propImageFile" name="images[]" class="form-control @error('images.*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp,image/gif" multiple />
              <p class="form-hint" style="margin-top:6px;">Up to 6 JPG, PNG, or WebP files (max 4MB each).</p>
              @error('images.*')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div>
              <span class="form-label" style="display:block;">Built-in Sample Images</span>
              <div class="preset-thumbs-grid" id="presetImagesWrap">
                @foreach($presetImages as $preset)
                  <button
                    type="button"
                    class="preset-thumb-btn {{ ! $property && $activePreset === $preset['path'] ? 'selected' : '' }}"
                    data-path="{{ $preset['path'] }}"
                    data-src="{{ asset($preset['path']) }}"
                    title="Use {{ $preset['label'] }} sample"
                  >
                    <img src="{{ asset($preset['path']) }}" alt="{{ $preset['label'] }}" />
                    <span class="preset-thumb-label">{{ $preset['label'] }}</span>
                  </button>
                @endforeach
              </div>
            </div>

            @if($isEdit && $property->images->isNotEmpty())
              <div style="padding-top:8px;border-top:1px solid var(--border-color);">
                <span class="form-label" style="display:block;margin-bottom:8px;">Existing Gallery Images (check to remove)</span>
                <div style="display:flex;flex-wrap:wrap;gap:10px;">
                  @foreach($property->images as $img)
                    <label style="display:flex;flex-direction:column;align-items:center;gap:6px;padding:7px;border:1px solid var(--border-color);border-radius:10px;cursor:pointer;background:var(--bg-subtle);">
                      <img src="{{ $img->url }}" alt="Property photo" style="width:78px;height:54px;object-fit:cover;border-radius:6px;" />
                      <span style="font-size:0.74rem;color:var(--text-muted);">
                        <input type="checkbox" name="delete_images[]" value="{{ $img->id }}" /> Remove
                      </span>
                    </label>
                  @endforeach
                </div>
              </div>
            @endif
          </div>
        </div>
      </section>
    </div>
  </div>

  <div class="form-footer-bar">
    <span class="form-footer-note">Fields marked with <span class="required-star">*</span> are required.</span>
    <div class="form-footer-actions">
      <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary" id="propertySubmitBtn">
        {{ $isEdit ? 'Update Property' : 'Save Property' }}
      </button>
    </div>
  </div>
</form>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const previewImg = document.getElementById('propImagePreview');
    const fileInput = document.getElementById('propImageFile');
    const presetInput = document.getElementById('presetImageInput');
    const presetButtons = document.querySelectorAll('.preset-thumb-btn');
    const typeSelect = document.getElementById('propType');
    const bedroomsGroup = document.getElementById('propBedroomsGroup');
    const bedroomsInput = document.getElementById('propBedrooms');

    function syncBedroomField() {
      if (!typeSelect || !bedroomsGroup || !bedroomsInput) return;
      const isShop = typeSelect.value === 'Shops';
      bedroomsGroup.style.display = isShop ? 'none' : '';
      bedroomsInput.disabled = isShop;
      bedroomsInput.required = !isShop;
      if (isShop) {
        bedroomsInput.value = '0';
      } else if (!bedroomsInput.value || bedroomsInput.value === '0') {
        bedroomsInput.value = typeSelect.value === 'Studio' ? '1' : '2';
      }
    }

    if (typeSelect) {
      syncBedroomField();
      typeSelect.addEventListener('change', syncBedroomField);
    }

    presetButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (fileInput) fileInput.value = '';
        if (presetInput) presetInput.value = btn.dataset.path;
        if (previewImg) previewImg.src = btn.dataset.src;
        presetButtons.forEach(b => b.classList.toggle('selected', b === btn));
      });
    });

    if (fileInput) {
      fileInput.addEventListener('change', function (e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        if (presetInput) presetInput.value = '';
        presetButtons.forEach(b => b.classList.remove('selected'));
        const reader = new FileReader();
        reader.onload = function (ev) {
          if (ev.target && ev.target.result && previewImg) {
            previewImg.src = ev.target.result;
          }
        };
        reader.readAsDataURL(file);
      });
    }
  });
</script>
@endpush
