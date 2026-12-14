<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public const TYPES = [
        'Apartment',
        'House',
        'Villa',
        'Studio',
        'Shops',
    ];

    public const AMENITIES = [
        'Covered Parking',
        'Two-Wheeler Parking',
        'Wi-Fi Ready',
        'Air Conditioning',
        'Lift Access',
        'Power Backup',
        '24/7 Security',
        'Modular Kitchen',
        'Balcony',
        'Garden Lawn',
        '24/7 Water Supply',
        'Pet Friendly',
    ];

    public const PRESET_IMAGES = [
        ['label' => 'Apartment', 'path' => 'user/assets/images/prop-apartment-1.jpg'],
        ['label' => 'House', 'path' => 'user/assets/images/prop-house-1.jpg'],
        ['label' => 'Villa', 'path' => 'user/assets/images/prop-villa-1.jpg'],
        ['label' => 'Highrise', 'path' => 'user/assets/images/prop-apartment-2.jpg'],
        ['label' => 'Duplex', 'path' => 'user/assets/images/prop-apartment-3.jpg'],
        ['label' => 'Home Hero', 'path' => 'user/assets/images/hero-home.jpg'],
        ['label' => 'Modern House', 'path' => 'user/assets/images/house.jpeg'],
        ['label' => 'Shops', 'path' => 'user/assets/images/shops.jpeg'],
    ];

    public function authorize(): bool
    {
        return $this->user()?->isApprovedActiveOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('type') === 'Shops') {
            $this->merge(['bedrooms' => 0]);
        }
    }

    public function rules(): array
    {
        $presetPaths = array_column(self::PRESET_IMAGES, 'path');
        $isShop = $this->input('type') === 'Shops';
        $property = $this->route('property');

        $deleteImageRule = $property
            ? Rule::exists('property_images', 'id')->where('property_id', $property->id)
            : 'exists:property_images,id';

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', Rule::in(self::TYPES)],
            'location' => ['required', 'string', 'min:3', 'max:255'],
            'address' => ['required', 'string', 'min:8', 'max:500'],
            'bedrooms' => [$isShop ? 'nullable' : 'required', 'integer', $isShop ? 'min:0' : 'min:1', 'max:15'],
            'bathrooms' => ['required', 'integer', 'min:0', 'max:15'],
            'area_sqft' => ['nullable', 'integer', 'min:100', 'max:50000'],
            'furnishing' => ['nullable', 'string', 'max:255'],
            'monthly_rent' => ['required', 'numeric', 'min:500', 'max:10000000'],
            'security_deposit' => ['required', 'numeric', 'min:0', 'max:50000000'],
            'status' => ['required', Rule::in(['Available', 'Rented'])],
            'is_featured' => ['nullable', 'boolean'],
            'description' => ['required', 'string', 'min:10'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:80'],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'preset_image' => ['nullable', 'string', Rule::in($presetPaths)],
            'delete_images' => ['nullable', 'array'],
            'delete_images.*' => ['integer', $deleteImageRule],
        ];
    }
}
