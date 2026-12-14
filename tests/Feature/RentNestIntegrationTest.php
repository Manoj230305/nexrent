<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RentNestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RentNestIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Owner is seeded via RentNestSeeder; create isolated fixtures for integration tests
        $this->seed(RentNestSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();

        User::create([
            'name' => 'Demo Customer',
            'email' => 'customer@example.test',
            'mobile' => '9876543210',
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make('password123'),
        ]);

        $availableProp = Property::create([
            'owner_id' => $owner->id,
            'name' => 'Fixture 2 BHK Apartment',
            'type' => 'Apartment',
            'location' => 'Anna Nagar, Madurai',
            'address' => 'Flat 101, Green View, Anna Nagar, Madurai',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'monthly_rent' => 14000,
            'security_deposit' => 28000,
            'status' => 'Available',
            'is_featured' => true,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Spacious 2 BHK apartment for integration tests.',
            'amenities' => ['Covered Parking'],
        ]);
        PropertyImage::create([
            'property_id' => $availableProp->id,
            'image_path' => 'user/assets/images/prop-apartment-1.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $rentedProp = Property::create([
            'owner_id' => $owner->id,
            'name' => 'Fixture 3 BHK House',
            'type' => 'House',
            'location' => 'KK Nagar, Madurai',
            'address' => 'No. 14, Lotus Street, KK Nagar, Madurai',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'monthly_rent' => 18000,
            'security_deposit' => 36000,
            'status' => 'Rented',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Occupied 3 BHK house for integration tests.',
            'amenities' => ['Power Backup'],
        ]);

        Tenant::create([
            'owner_id' => $owner->id,
            'property_id' => $rentedProp->id,
            'name' => 'Existing Active Tenant',
            'email' => 'active.tenant@example.test',
            'mobile' => '9840122310',
            'address' => '14, East Masi Street, Madurai',
            'monthly_rent' => 18000,
            'security_deposit' => 36000,
            'start_date' => '2026-06-01',
            'status' => 'Active',
        ]);
    }

    protected function owner(): User
    {
        return User::where('role', 'owner')->firstOrFail();
    }

    protected function customer(): User
    {
        return User::where('role', 'customer')->firstOrFail();
    }

    public function test_public_user_portal_browsing_and_filtering(): void
    {
        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Featured Rental Properties')
            ->assertSee('+91 9842392135')
            ->assertSee('chiwakumar1972@gmail.com')
            ->assertDontSee($this->owner()->email)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('RealEstateAgent', false)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get('/properties')->assertOk()->assertSee('Our Properties');
        $this->get('/properties?q=Madurai&available_only=1')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $prop = Property::where('status', 'Available')->firstOrFail();
        $this->get("/properties/{$prop->id}")->assertOk()->assertSee($prop->name)->assertSee('Book Now');
        $this->get($prop->public_url)
            ->assertOk()
            ->assertSee('<link rel="canonical" href="' . e($prop->public_url) . '"', false)
            ->assertSee('BreadcrumbList', false);

        $this->get("/properties/{$prop->id}/outdated-slug")
            ->assertStatus(301)
            ->assertRedirect($prop->public_url);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<urlset', false)
            ->assertSee($prop->public_url, false);

        $this->get('/login')->assertOk()->assertSee('noindex, nofollow', false);
        $this->get('/register')->assertOk()->assertSee('noindex, nofollow', false);
    }

    public function test_route_protection_and_property_preservation_across_customer_login(): void
    {
        $availableProp = Property::where('status', 'Available')->firstOrFail();

        // Guests are redirected to respective login pages
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get("/booking/{$availableProp->id}")->assertRedirect('/login');

        // Preserving selected property across login
        $this->get("/login?propertyId={$availableProp->id}")
            ->assertOk()
            ->assertSee('Continuing booking for: ' . $availableProp->name);

        $this->post('/login', [
            'email' => 'customer@example.test',
            'password' => 'password123',
            'property_id' => $availableProp->id,
        ])->assertRedirect("/booking/{$availableProp->id}");

        // Customer cannot access Admin Portal
        $this->actingAs($this->customer())
            ->get('/admin/dashboard')
            ->assertRedirect('/');
    }

    public function test_customer_registration_booking_submission_and_owner_review(): void
    {
        $availableProp = Property::where('status', 'Available')->firstOrFail();

        $this->post('/register', [
            'name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'mobile' => '9876543211',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'property_id' => $availableProp->id,
        ])->assertRedirect("/booking/{$availableProp->id}");

        $newCustomer = User::where('email', 'newcustomer@example.com')->firstOrFail();

        // Submit booking request
        $response = $this->actingAs($newCustomer)->post("/booking/{$availableProp->id}", [
            'customer_name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'mobile' => '9876543211',
            'move_in_date' => now()->addDays(5)->toDateString(),
            'rental_duration' => '11 Months',
            'message' => 'Looking forward to viewing.',
        ]);

        $booking = BookingRequest::where('user_id', $newCustomer->id)->latest('id')->firstOrFail();
        $response->assertRedirect("/booking-success/{$booking->id}");

        $this->actingAs($newCustomer)
            ->get("/booking-success/{$booking->id}")
            ->assertOk()
            ->assertSee($booking->reference_no);

        // Other customer cannot view someone else's confirmation
        $this->actingAs($this->customer())
            ->get("/booking-success/{$booking->id}")
            ->assertForbidden();

        // Owner approves booking request once; cannot re-reject an already approved booking
        $this->actingAs($this->owner())
            ->patch("/admin/bookings/{$booking->id}/approve")
            ->assertRedirect();

        $this->assertEquals('Approved', $booking->fresh()->status);

        $this->actingAs($this->owner())
            ->patch("/admin/bookings/{$booking->id}/reject")
            ->assertSessionHas('error');

        $this->assertEquals('Approved', $booking->fresh()->status);
    }

    public function test_admin_property_crud_and_shops_without_bedrooms(): void
    {
        Storage::fake('public');

        $this->actingAs($this->owner())
            ->post('/admin/properties', [
                'name' => 'Test Sunset Villa',
                'type' => 'Villa',
                'location' => 'Adyar, Chennai',
                'address' => 'No. 55, Sunset Avenue, Adyar, Chennai 600020',
                'bedrooms' => 3,
                'bathrooms' => 3,
                'monthly_rent' => 28000,
                'security_deposit' => 56000,
                'status' => 'Available',
                'description' => 'Spacious test villa with private lawn and covered parking.',
                'amenities' => ['Covered Parking', 'Power Backup'],
                'images' => [UploadedFile::fake()->image('villa.jpg')],
            ])->assertRedirect('/admin/properties');

        $created = Property::where('name', 'Test Sunset Villa')->firstOrFail();
        $this->assertCount(1, $created->images);
        $firstImagePath = $created->images->first()->image_path;

        // Uploading a new photo on Edit makes it the primary image and serves via storage fallback route
        $this->actingAs($this->owner())
            ->put("/admin/properties/{$created->id}", [
                'name' => 'Test Sunset Villa',
                'type' => 'Villa',
                'location' => 'Adyar, Chennai',
                'address' => 'No. 55, Sunset Avenue, Adyar, Chennai 600020',
                'bedrooms' => 3,
                'bathrooms' => 3,
                'monthly_rent' => 28000,
                'security_deposit' => 56000,
                'status' => 'Available',
                'description' => 'Spacious test villa with private lawn and covered parking.',
                'images' => [UploadedFile::fake()->image('updated-villa.jpg')],
            ])->assertRedirect('/admin/properties');

        $created->refresh()->load('primaryImage', 'images');
        $this->assertCount(2, $created->images);
        $this->assertNotEquals($firstImagePath, $created->primaryImage->image_path);

        $this->get('/storage/' . $created->primaryImage->image_path)->assertOk();

        // Shops do not require bedrooms and store bedrooms = 0
        $this->actingAs($this->owner())
            ->post('/admin/properties', [
                'name' => 'Corner Retail Shop',
                'type' => 'Shops',
                'location' => 'Bypass Road, Madurai',
                'address' => 'Shop 3, Bypass Road, Madurai 625016',
                'bathrooms' => 1,
                'monthly_rent' => 9500,
                'security_deposit' => 19000,
                'status' => 'Available',
                'description' => 'Ground-floor commercial shop space.',
                'preset_image' => 'user/assets/images/shops.jpeg',
            ])->assertRedirect('/admin/properties');

        $shop = Property::where('name', 'Corner Retail Shop')->firstOrFail();
        $this->assertSame(0, $shop->bedrooms);
        $this->assertSame('pending', $shop->listing_status);

        // Cannot appear on public User Portal until Super Admin approves the listing
        $this->get('/properties?type=Shops')->assertOk()->assertDontSee('Corner Retail Shop');

        $superAdmin = User::where('role', 'super_admin')->firstOrFail();
        $this->actingAs($superAdmin)->patch("/super-admin/properties/{$shop->id}/approve")->assertRedirect();
        $this->flushSession();
        auth()->logout();

        $this->get('/properties?type=Shops')
            ->assertOk()
            ->assertSee('Corner Retail Shop')
            ->assertDontSee('id="filter-bedrooms"');
    }

    public function test_tenant_assignment_optional_fields_and_end_tenancy(): void
    {
        $availableProp = Property::where('status', 'Available')->firstOrFail();
        $rentedProp = Property::where('status', 'Rented')->firstOrFail();

        // Cannot assign tenant to already Rented property
        $this->actingAs($this->owner())
            ->post('/admin/tenants', [
                'name' => 'Duplicate Attempt',
                'property_id' => $rentedProp->id,
                'monthly_rent' => 15000,
                'security_deposit' => 30000,
            ])->assertSessionHasErrors('property_id');

        // Assign tenant to Available property with optional email, mobile, address, start_date, and end_date omitted
        $this->actingAs($this->owner())
            ->post('/admin/tenants', [
                'name' => 'Meera Nair',
                'property_id' => $availableProp->id,
                'monthly_rent' => $availableProp->monthly_rent,
                'security_deposit' => $availableProp->security_deposit,
            ])->assertRedirect('/admin/tenants');

        $this->assertEquals('Rented', $availableProp->fresh()->status);
        $tenant = Tenant::where('name', 'Meera Nair')->firstOrFail();
        $this->assertNull($tenant->email);
        $this->assertNull($tenant->mobile);

        // End tenancy restores property to Available
        $this->actingAs($this->owner())
            ->patch("/admin/tenants/{$tenant->id}/end-tenancy")
            ->assertRedirect('/admin/tenants');

        $this->assertEquals('Vacated', $tenant->fresh()->status);
        $this->assertEquals('Available', $availableProp->fresh()->status);
    }

    public function test_rent_generation_partial_payments_and_reports(): void
    {
        $owner = $this->owner();
        $futureCycle = '2027-02';

        // Generate monthly rent records for future cycle
        $this->actingAs($owner)
            ->post('/admin/rent/generate', [
                'billing_cycle' => $futureCycle,
                'due_day' => 5,
            ])->assertRedirect("/admin/rent?cycle={$futureCycle}");

        $record = RentRecord::where('billing_cycle', $futureCycle)->firstOrFail();
        $half = floor($record->amount_due / 2);
        $remainder = $record->amount_due - $half;

        // Partial payment 1
        $this->actingAs($owner)
            ->post('/admin/rent/payments', [
                'rent_record_id' => $record->id,
                'amount' => $half,
                'payment_date' => '2027-02-02',
                'payment_method' => 'UPI',
                'reference' => 'UPI-PART-1',
            ])->assertRedirect();

        $record->refresh();
        $this->assertEquals('Partial', $record->status);
        $this->assertEquals($remainder, $record->balance);

        // Partial payment 2 settles in full
        $this->actingAs($owner)
            ->post('/admin/rent/payments', [
                'rent_record_id' => $record->id,
                'amount' => $remainder,
                'payment_date' => '2027-02-04',
                'payment_method' => 'Bank Transfer',
                'reference' => 'NEFT-PART-2',
            ])->assertRedirect();

        $record->refresh();
        $this->assertEquals('Paid', $record->status);
        $this->assertEquals(0.0, $record->balance);

        // Dashboard, Reports & Excel export
        $this->actingAs($owner)->get('/admin/dashboard')->assertOk();
        $this->actingAs($owner)->get('/admin/reports')->assertOk();
        $this->actingAs($owner)
            ->get('/admin/reports/export?period=ALL')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($owner)->get('/admin/settings')->assertOk();
    }

    public function test_admin_login_is_rate_limited(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertDontSee('Managed Portfolio')
            ->assertDontSee('Monthly Target')
            ->assertDontSee('Active Occupancy')
            ->assertSee('Rent Ledger');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'admin@nex.com',
                'password' => 'wrongpass',
            ])->assertRedirect();
        }

        $this->post('/admin/login', [
            'email' => 'admin@nex.com',
            'password' => 'wrongpass',
        ])->assertStatus(429);
    }
}
