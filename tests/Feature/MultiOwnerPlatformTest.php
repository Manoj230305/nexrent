<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\OwnerProfile;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RentNestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiOwnerPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RentNestSeeder::class);
        PlatformSetting::clearCache();
    }

    private function superAdmin(): User
    {
        return User::where('role', 'super_admin')->firstOrFail();
    }

    private function createApprovedOwner(string $name, string $business, string $email, string $city): User
    {
        $owner = User::create([
            'name' => $name,
            'email' => $email,
            'mobile' => '9876500001',
            'role' => 'owner',
            'is_active' => true,
            'password' => Hash::make('Password123'),
        ]);

        OwnerProfile::create([
            'user_id' => $owner->id,
            'business_name' => $business,
            'owner_name' => $name,
            'contact_number' => '9876500001',
            'public_email' => 'inquiries-' . $owner->id . '@nexrent.test',
            'city' => $city,
            'account_status' => 'active',
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);

        return $owner;
    }

    private function createPropertyForOwner(User $owner, array $overrides = []): Property
    {
        return Property::create(array_merge([
            'owner_id' => $owner->id,
            'name' => 'Sample Property ' . uniqid(),
            'type' => 'Apartment',
            'location' => 'Anna Nagar, Madurai',
            'address' => '12 Main Street, Anna Nagar, Madurai 625020',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'monthly_rent' => 15000,
            'security_deposit' => 30000,
            'status' => 'Available',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Well-maintained residential rental home.',
            'amenities' => ['Covered Parking'],
        ], $overrides));
    }

    public function test_three_owners_registration_approval_and_strict_data_isolation(): void
    {
        $superAdmin = $this->superAdmin();
        $ownerA = User::where('role', 'owner')->firstOrFail();

        // Owner B self-registers -> pending approval -> blocked from Owner Admin modules
        $this->post('/admin/register', [
            'name' => 'Karthik Raja',
            'business_name' => 'Karthik Homes',
            'email' => 'ownerb@example.test',
            'mobile' => '9840011223',
            'public_email' => 'hello@karthikhomes.test',
            'city' => 'Coimbatore',
            'address' => 'RS Puram, Coimbatore',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
        ])->assertRedirect('/admin/account-status');

        $ownerB = User::where('email', 'ownerb@example.test')->firstOrFail();
        $this->assertEquals('pending', $ownerB->ownerProfile->approval_status);

        $this->actingAs($ownerB)->get('/admin/dashboard')->assertRedirect('/admin/account-status');
        $this->actingAs($ownerB)->get('/admin/properties')->assertRedirect('/admin/account-status');

        // Super Admin approves Owner B
        $this->actingAs($superAdmin)
            ->patch("/super-admin/owners/{$ownerB->id}/approve")
            ->assertRedirect();

        $ownerB = $ownerB->fresh();
        $this->assertTrue($ownerB->isApprovedActiveOwner());
        $this->actingAs($ownerB)->get('/admin/dashboard')->assertOk();

        // Owner C created directly by Super Admin
        $ownerC = $this->createApprovedOwner('Priya Mani', 'Priya Estates', 'ownerc@example.test', 'Trichy');

        // Create isolated properties for each owner
        $propA = $this->createPropertyForOwner($ownerA, ['name' => 'Owner A Madurai Flat']);
        $propB = $this->createPropertyForOwner($ownerB, ['name' => 'Owner B Coimbatore Villa', 'location' => 'RS Puram, Coimbatore']);
        $propC = $this->createPropertyForOwner($ownerC, ['name' => 'Owner C Trichy House', 'location' => 'Thillai Nagar, Trichy']);

        // Owner B assigns a tenant & generates rent
        $this->actingAs($ownerB)->post('/admin/tenants', [
            'name' => 'Owner B Tenant',
            'property_id' => $propB->id,
            'monthly_rent' => 15000,
            'security_deposit' => 30000,
        ])->assertRedirect('/admin/tenants');

        $tenantB = Tenant::where('name', 'Owner B Tenant')->firstOrFail();
        $rentB = RentRecord::where('tenant_id', $tenantB->id)->firstOrFail();

        $this->assertEquals($ownerB->id, $tenantB->owner_id);
        $this->assertEquals($ownerB->id, $rentB->owner_id);
        $this->assertDatabaseHas('tenancies', [
            'owner_id' => $ownerB->id,
            'tenant_id' => $tenantB->id,
            'property_id' => $propB->id,
            'status' => 'Active',
        ]);

        // Strict isolation: Owner A only sees Owner A's data
        $this->actingAs($ownerA)->get('/admin/properties')
            ->assertOk()
            ->assertSee($propA->name)
            ->assertDontSee($propB->name)
            ->assertDontSee($propC->name);

        $this->actingAs($ownerA)->get('/admin/tenants')
            ->assertOk()
            ->assertDontSee('Owner B Tenant');

        $this->actingAs($ownerA)->get('/admin/rent')
            ->assertOk()
            ->assertDontSee('Owner B Tenant');

        // Cross-owner IDOR attempts must fail with 403 or validation errors
        $this->actingAs($ownerA)->get("/admin/properties/{$propB->id}/edit")->assertForbidden();
        $this->actingAs($ownerA)->put("/admin/properties/{$propB->id}", [
            'name' => 'Hacked Property',
            'type' => 'Apartment',
            'location' => 'Madurai',
            'address' => '123 Fake Address',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'monthly_rent' => 10000,
            'security_deposit' => 20000,
            'status' => 'Available',
            'description' => 'Should never be updated.',
        ])->assertForbidden();
        $this->actingAs($ownerA)->patch("/admin/properties/{$propB->id}/archive")->assertForbidden();
        $this->actingAs($ownerA)->delete("/admin/properties/{$propB->id}")->assertForbidden();

        $this->actingAs($ownerA)->get("/admin/tenants/{$tenantB->id}/edit")->assertForbidden();
        $this->actingAs($ownerA)->patch("/admin/tenants/{$tenantB->id}/end-tenancy")->assertForbidden();
        $this->actingAs($ownerA)->delete("/admin/tenants/{$tenantB->id}")->assertForbidden();

        $this->actingAs($ownerA)->post('/admin/rent/records', [
            'tenant_id' => $tenantB->id,
            'billing_cycle' => '2027-04',
            'due_date' => '2027-04-05',
            'amount_due' => 15000,
        ])->assertSessionHasErrors('tenant_id');

        $this->actingAs($ownerA)->post('/admin/rent/payments', [
            'rent_record_id' => $rentB->id,
            'amount' => 5000,
            'payment_date' => '2027-01-05',
            'payment_method' => 'UPI',
        ])->assertSessionHasErrors('rent_record_id');
    }

    public function test_common_user_portal_displays_all_approved_owners_properties_together(): void
    {
        $superAdmin = $this->superAdmin();
        $ownerA = User::where('role', 'owner')->firstOrFail();
        $ownerB = $this->createApprovedOwner('Owner B', 'B Properties', 'ownerb@example.test', 'Coimbatore');
        $ownerC = $this->createApprovedOwner('Owner C', 'C Homes', 'ownerc@example.test', 'Trichy');

        $p1 = $this->createPropertyForOwner($ownerA, ['name' => 'Alpha Madurai Flat', 'location' => 'Anna Nagar, Madurai', 'address' => '12 Anna Nagar, Madurai', 'is_featured' => true]);
        $p2 = $this->createPropertyForOwner($ownerA, ['name' => 'Alpha Chennai Studio', 'location' => 'Adyar, Chennai', 'address' => '45 Adyar Main Rd, Chennai', 'type' => 'Studio']);
        $p3 = $this->createPropertyForOwner($ownerB, ['name' => 'Beta Coimbatore Villa', 'location' => 'RS Puram, Coimbatore', 'address' => '88 RS Puram, Coimbatore', 'type' => 'Villa']);
        $p4 = $this->createPropertyForOwner($ownerB, ['name' => 'Beta Madurai Home', 'location' => 'KK Nagar, Madurai', 'address' => '19 KK Nagar, Madurai', 'type' => 'House']);
        $p5 = $this->createPropertyForOwner($ownerC, ['name' => 'Gamma Trichy Shop', 'location' => 'Thillai Nagar, Trichy', 'address' => '7 Thillai Nagar, Trichy', 'type' => 'Shops', 'bedrooms' => 0]);

        // Rented property should not appear in public available listing
        $rented = $this->createPropertyForOwner($ownerC, ['name' => 'Gamma Leased Flat', 'status' => 'Rented']);

        // All 5 available properties from A, B, and C appear together in the single User Portal
        $this->get('/properties')
            ->assertOk()
            ->assertSee($p1->name)
            ->assertSee($p2->name)
            ->assertSee($p3->name)
            ->assertSee($p4->name)
            ->assertSee($p5->name)
            ->assertDontSee($rented->name)
            ->assertDontSee($ownerA->email)
            ->assertDontSee($ownerB->email)
            ->assertDontSee($ownerC->email);

        // Search across owners works seamlessly
        $this->get('/properties?q=Madurai')
            ->assertOk()
            ->assertSee($p1->name)
            ->assertSee($p4->name)
            ->assertDontSee($p2->name)
            ->assertDontSee($p3->name);

        // Property details shows public owner business contact, never login email
        $this->get($p3->public_url)
            ->assertOk()
            ->assertSee('B Properties')
            ->assertSee('inquiries-' . $ownerB->id . '@nexrent.test')
            ->assertDontSee($ownerB->email);

        // Suspending Owner B hides Owner B's properties from User Portal
        $this->actingAs($superAdmin)->patch("/super-admin/owners/{$ownerB->id}/toggle-status")->assertRedirect();
        $this->get('/properties')->assertDontSee($p3->name)->assertDontSee($p4->name);
        $this->get($p3->public_url)->assertNotFound();

        // Reactivating Owner B restores visibility
        $this->actingAs($superAdmin)->patch("/super-admin/owners/{$ownerB->id}/toggle-status")->assertRedirect();
        $this->get('/properties')->assertSee($p3->name);

        // Deactivating a specific listing hides it without touching other listings of Owner B
        $this->actingAs($superAdmin)->patch("/super-admin/properties/{$p3->id}/toggle-active")->assertRedirect();
        $this->flushSession();
        auth()->logout();
        $this->get('/properties')->assertDontSee($p3->name)->assertSee($p4->name);
        $this->get($p3->public_url)->assertNotFound();

        // By default, owner-created listings require Super Admin approval before appearing on User Portal
        $this->actingAs($ownerC)->post('/admin/properties', [
            'name' => 'Moderated Trichy Loft',
            'type' => 'Studio',
            'location' => 'Srirangam, Trichy',
            'address' => '22 Temple Street, Srirangam, Trichy 620006',
            'bedrooms' => 1,
            'bathrooms' => 1,
            'monthly_rent' => 11000,
            'security_deposit' => 22000,
            'status' => 'Available',
            'description' => 'Quiet studio awaiting listing approval.',
            'preset_image' => 'user/assets/images/prop-apartment-1.jpg',
        ])->assertRedirect('/admin/properties');

        $moderated = Property::where('name', 'Moderated Trichy Loft')->firstOrFail();
        $this->assertEquals('pending', $moderated->listing_status);
        $this->flushSession();
        auth()->logout();
        $this->get('/properties')->assertDontSee('Moderated Trichy Loft');
        $this->get($moderated->public_url)->assertNotFound();

        // Rejecting with a reason keeps listing hidden until owner updates & Super Admin approves
        $this->actingAs($superAdmin)->patch("/super-admin/properties/{$moderated->id}/reject", [
            'listing_rejection_reason' => 'Add clear interior photos.',
        ])->assertRedirect();
        $this->assertEquals('rejected', $moderated->fresh()->listing_status);
        $this->flushSession();
        auth()->logout();
        $this->get('/properties')->assertDontSee('Moderated Trichy Loft');

        // Super Admin approves -> now visible on common User Portal and location filter works in Super Admin oversight
        $this->actingAs($superAdmin)->patch("/super-admin/properties/{$moderated->id}/approve")->assertRedirect();
        $this->actingAs($superAdmin)->get('/super-admin/properties?location=' . urlencode('Srirangam, Trichy'))
            ->assertOk()
            ->assertSee('Moderated Trichy Loft');

        $this->flushSession();
        auth()->logout();
        $this->get('/properties')->assertSee('Moderated Trichy Loft');
    }

    public function test_booking_requests_route_to_exact_property_owner_only(): void
    {
        $superAdmin = $this->superAdmin();
        $ownerA = User::where('role', 'owner')->firstOrFail();
        $ownerB = $this->createApprovedOwner('Owner B', 'B Realty', 'ownerb@example.test', 'Chennai');
        $propB = $this->createPropertyForOwner($ownerB, ['name' => 'Chennai Sea View Flat', 'location' => 'Besant Nagar, Chennai']);

        $customer = User::create([
            'name' => 'Anitha S',
            'email' => 'anitha@example.test',
            'mobile' => '9876543219',
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make('Secret1234'),
        ]);

        // Even if payload tampers with owner_id, server assigns owner_id from $propB->owner_id
        $this->actingAs($customer)->post("/booking/{$propB->id}", [
            'owner_id' => $ownerA->id,
            'customer_name' => 'Anitha S',
            'email' => 'anitha@example.test',
            'mobile' => '9876543219',
            'move_in_date' => now()->addDays(7)->toDateString(),
            'rental_duration' => '12 Months (1 Year)',
            'message' => 'Interested in 1-year lease.',
        ])->assertRedirect();

        $booking = BookingRequest::where('property_id', $propB->id)->firstOrFail();
        $this->assertEquals($ownerB->id, $booking->owner_id);

        // Owner A cannot see or act on Owner B's booking
        $this->actingAs($ownerA)->get('/admin/bookings')->assertOk()->assertDontSee($booking->reference_no);
        $this->actingAs($ownerA)->patch("/admin/bookings/{$booking->id}/approve")->assertForbidden();
        $this->actingAs($ownerA)->patch("/admin/bookings/{$booking->id}/reject")->assertForbidden();

        // Owner B sees and approves the booking
        $this->actingAs($ownerB)->get('/admin/bookings')->assertOk()->assertSee($booking->reference_no);
        $this->actingAs($ownerB)->patch("/admin/bookings/{$booking->id}/approve")->assertRedirect();
        $this->assertEquals('Approved', $booking->fresh()->status);

        // Super Admin oversees the booking in Booking Oversight
        $this->actingAs($superAdmin)->get('/super-admin/bookings')
            ->assertOk()
            ->assertSee($booking->reference_no)
            ->assertSee('B Realty');

        // Owner B onboards customer as Tenant -> Tenancy created & Property marked Rented
        $this->actingAs($ownerB)->post('/admin/tenants', [
            'name' => $booking->customer_name,
            'email' => $booking->email,
            'mobile' => $booking->mobile,
            'property_id' => $propB->id,
            'booking_request_id' => $booking->id,
            'monthly_rent' => $propB->monthly_rent,
            'security_deposit' => $propB->security_deposit,
            'start_date' => $booking->move_in_date->toDateString(),
        ])->assertRedirect('/admin/tenants');

        $this->assertEquals('Rented', $propB->fresh()->status);
        $this->assertEquals(1, Tenancy::where('property_id', $propB->id)->where('status', 'Active')->count());
        $this->get('/properties')->assertDontSee('Chennai Sea View Flat');
    }

    public function test_super_admin_panel_access_control_and_modules(): void
    {
        $superAdmin = $this->superAdmin();
        $owner = User::where('role', 'owner')->firstOrFail();
        $customer = User::create([
            'name' => 'Ramesh K',
            'email' => 'ramesh@example.test',
            'mobile' => '9876543215',
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make('Secret1234'),
        ]);

        // Unauthenticated -> /super-admin/login
        $this->get('/super-admin/dashboard')->assertRedirect('/super-admin/login');

        // Owners & customers cannot access Super Admin panel
        $this->actingAs($owner)->get('/super-admin/dashboard')->assertRedirect('/admin/dashboard');
        $this->actingAs($customer)->get('/super-admin/dashboard')->assertRedirect('/');

        // Super Admin logs in and accesses all modules
        $this->post('/super-admin/login', [
            'email' => 'superadmin@nex.com',
            'password' => 'rent123',
        ])->assertRedirect('/super-admin/dashboard');

        $this->actingAs($superAdmin)->get('/super-admin/dashboard')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/owners')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/owners/create')->assertOk();
        $this->actingAs($superAdmin)->get("/super-admin/owners/{$owner->id}")->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/properties')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/bookings')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/customers')->assertOk()->assertSee('Ramesh K');
        $this->actingAs($superAdmin)->get("/super-admin/customers/{$customer->id}")->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/reports')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/settings')->assertOk();

        // Deactivate customer -> customer cannot access booking routes
        $this->actingAs($superAdmin)->patch("/super-admin/customers/{$customer->id}/toggle-status")->assertRedirect();
        $this->assertFalse($customer->fresh()->is_active);
        $this->actingAs($customer->fresh())->get('/booking')->assertRedirect('/login');
    }

    public function test_deleting_property_with_active_tenant_and_tenancy_respects_mysql_restrict_fk(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $database = DB::getDatabaseName();
            $rules = DB::select(
                "SELECT TABLE_NAME, CONSTRAINT_NAME, DELETE_RULE
                 FROM information_schema.REFERENTIAL_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = ?
                   AND TABLE_NAME IN ('tenants', 'tenancies')
                   AND CONSTRAINT_NAME IN ('tenants_property_id_foreign', 'tenancies_property_id_foreign')",
                [$database]
            );

            $this->assertCount(2, $rules);
            foreach ($rules as $rule) {
                $this->assertSame('RESTRICT', strtoupper((string) $rule->DELETE_RULE));
            }
        }

        $owner = $this->createApprovedOwner('Owner FK', 'FK Estates', 'ownerfk@example.test', 'Madurai');
        $property = $this->createPropertyForOwner($owner, [
            'name' => 'FK Protected Flat',
            'location' => 'KK Nagar, Madurai',
        ]);

        $this->actingAs($owner)->post('/admin/tenants', [
            'name' => 'Karthik R',
            'email' => 'karthik@example.test',
            'mobile' => '9876543299',
            'property_id' => $property->id,
            'monthly_rent' => 15000,
            'security_deposit' => 30000,
            'start_date' => now()->toDateString(),
        ])->assertRedirect('/admin/tenants');

        $tenant = Tenant::where('email', 'karthik@example.test')->firstOrFail();
        $tenancy = Tenancy::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame($property->id, $tenant->property_id);
        $this->assertSame($property->id, $tenancy->property_id);

        $this->actingAs($owner)->delete("/admin/properties/{$property->id}")->assertRedirect('/admin/properties');

        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
        $this->assertNull($tenant->fresh()->property_id);
        $this->assertSame('Vacated', $tenant->fresh()->status);
        $this->assertNull($tenancy->fresh()->property_id);
        $this->assertSame('Vacated', $tenancy->fresh()->status);
    }

    public function test_owner_admin_settings_business_profile_and_password_updates(): void
    {
        $owner = $this->createApprovedOwner('Arjun V', 'Arjun Estates', 'arjun@example.test', 'Madurai');
        $property = $this->createPropertyForOwner($owner, [
            'name' => 'Arjun Skyline Villa',
            'location' => 'Anna Nagar, Madurai',
        ]);

        $this->actingAs($owner)->get('/admin/settings')
            ->assertOk()
            ->assertSee('Portfolio &amp; Public Business Settings', false)
            ->assertSee('Owner Profile')
            ->assertSee('Change Password');

        // 1. Update public business settings independently
        $this->actingAs($owner)->put('/admin/settings/business', [
            'business_name' => 'Skyline Signature Homes',
            'public_email' => 'desk@skylinehomes.test',
            'contact_number' => '9876501234',
            'city' => 'Coimbatore',
            'address' => '14 Race Course Road, Coimbatore',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $profile = $owner->fresh()->ownerProfile;
        $this->assertSame('Skyline Signature Homes', $profile->business_name);
        $this->assertSame('desk@skylinehomes.test', $profile->public_email);
        $this->assertSame('9876501234', $profile->contact_number);
        $this->assertSame('Coimbatore', $profile->city);
        $this->assertSame('14 Race Course Road, Coimbatore', $profile->address);

        // Public User Portal shows updated business identity, not login email
        $this->flushSession();
        auth()->logout();
        $this->get($property->public_url)
            ->assertOk()
            ->assertSee('Skyline Signature Homes')
            ->assertSee('desk@skylinehomes.test')
            ->assertDontSee('arjun@example.test');

        // 2. Update personal profile without clobbering dedicated business contact_number
        $this->actingAs($owner)->put('/admin/settings/profile', [
            'name' => 'Arjun Verma',
            'email' => 'arjun.verma@example.test',
            'mobile' => '9876599999',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $owner = $owner->fresh('ownerProfile');
        $this->assertSame('Arjun Verma', $owner->name);
        $this->assertSame('arjun.verma@example.test', $owner->email);
        $this->assertSame('9876599999', $owner->mobile);
        $this->assertSame('9876501234', $owner->ownerProfile->contact_number);
        $this->assertSame('Arjun Verma', $owner->ownerProfile->owner_name);

        // 3. Update owner password securely
        $this->actingAs($owner)->put('/admin/settings/password', [
            'current_password' => 'Password123',
            'password' => 'NewSecret99',
            'password_confirmation' => 'NewSecret99',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewSecret99', $owner->fresh()->password));
    }
}
