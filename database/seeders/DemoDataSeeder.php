<?php

namespace Database\Seeders;

use App\Models\BookingRequest;
use App\Models\OwnerProfile;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\RentPayment;
use App\Models\RentRecord;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RentNestSeeder::class);

        $superAdmin = User::where('role', 'super_admin')->first();
        $owner1 = User::where('email', 'admin@nex.com')->firstOrFail();

        // Ensure Owner 1 profile has complete city/address details
        OwnerProfile::updateOrCreate(
            ['user_id' => $owner1->id],
            [
                'business_name' => 'Shivakumar Rentals',
                'owner_name' => 'Shivakumar T K',
                'contact_number' => '9842392135',
                'public_email' => 'chiwakumar1972@gmail.com',
                'city' => 'Madurai',
                'address' => 'Krishnapuram Colony, Madurai 625014',
                'account_status' => 'active',
                'approval_status' => 'approved',
                'approved_at' => now()->subMonths(6),
                'approved_by' => $superAdmin?->id,
            ]
        );

        // -----------------------------------------------------------------
        // 1. Additional Independent Property Owners
        // -----------------------------------------------------------------
        $owner2 = $this->upsertOwner([
            'name' => 'Sundaram Natarajan',
            'email' => 'sundaram.homes@nex.com',
            'mobile' => '9840145670',
            'password' => 'owner123',
            'business_name' => 'Sundaram Residency & Homes',
            'public_email' => 'rentals@sundaramhomes.in',
            'city' => 'Chennai',
            'address' => 'No. 18, 2nd Main Road, Adyar, Chennai 600020',
            'approval_status' => 'approved',
            'account_status' => 'active',
            'approved_by' => $superAdmin?->id,
        ]);

        $owner3 = $this->upsertOwner([
            'name' => 'Lakshmi Narayanan',
            'email' => 'lakshmi.estates@nex.com',
            'mobile' => '9894022311',
            'password' => 'owner123',
            'business_name' => 'Kovai Heritage Properties',
            'public_email' => 'desk@kovaiheritage.in',
            'city' => 'Coimbatore',
            'address' => '42 DB Road, RS Puram, Coimbatore 641002',
            'approval_status' => 'approved',
            'account_status' => 'active',
            'approved_by' => $superAdmin?->id,
        ]);

        $owner4 = $this->upsertOwner([
            'name' => 'Muthukumar Velusamy',
            'email' => 'muthu.properties@nex.com',
            'mobile' => '9443188790',
            'password' => 'owner123',
            'business_name' => 'Cauvery Commercial & Homes',
            'public_email' => 'bookings@cauveryhomes.in',
            'city' => 'Trichy',
            'address' => '15 Salai Road, Thillai Nagar, Trichy 620018',
            'approval_status' => 'approved',
            'account_status' => 'active',
            'approved_by' => $superAdmin?->id,
        ]);

        // Pending & Suspended Owners for Super Admin Governance Demo
        $pendingOwner1 = $this->upsertOwner([
            'name' => 'Senthil Kumar P',
            'email' => 'senthil.salem@nex.com',
            'mobile' => '9789033412',
            'password' => 'owner123',
            'business_name' => 'Senthil Prime Spaces',
            'public_email' => 'senthil@primespaces.in',
            'city' => 'Salem',
            'address' => '74 Brindavan Road, Fairlands, Salem 636016',
            'approval_status' => 'pending',
            'account_status' => 'active',
            'approved_by' => null,
        ]);

        $this->upsertOwner([
            'name' => 'Anandhi Subramanian',
            'email' => 'anandhi.erode@nex.com',
            'mobile' => '9600177820',
            'password' => 'owner123',
            'business_name' => 'Anandhi Comfort Homes',
            'public_email' => 'care@anandhihomes.in',
            'city' => 'Erode',
            'address' => '9 Perundurai Main Road, Erode 638011',
            'approval_status' => 'pending',
            'account_status' => 'active',
            'approved_by' => null,
        ]);

        $suspendedOwner = $this->upsertOwner([
            'name' => 'Prakash Rajendran',
            'email' => 'prakash.vellore@nex.com',
            'mobile' => '9842155609',
            'password' => 'owner123',
            'business_name' => 'Vellore Metro Rentals',
            'public_email' => 'info@velloremetro.in',
            'city' => 'Vellore',
            'address' => '21 Chittoor High Road, Katpadi, Vellore 632007',
            'approval_status' => 'approved',
            'account_status' => 'suspended',
            'approved_by' => $superAdmin?->id,
        ]);

        // -----------------------------------------------------------------
        // 2. Customers
        // -----------------------------------------------------------------
        $customers = [
            $this->upsertCustomer('Aravind Krishnan', 'aravind.krishnan@gmail.com', '9840911223', true),
            $this->upsertCustomer('Divya Bharathi', 'divya.bharathi@gmail.com', '9789544332', true),
            $this->upsertCustomer('Vignesh Mohan', 'vignesh.mohan@gmail.com', '9940266778', true),
            $this->upsertCustomer('Kavitha Selvam', 'kavitha.selvam@gmail.com', '9600833445', true),
            $this->upsertCustomer('Harish Babu', 'harish.babu@gmail.com', '9842712345', true),
            $this->upsertCustomer('Nandhini Raj', 'nandhini.raj@gmail.com', '9442098765', false),
        ];

        // -----------------------------------------------------------------
        // 3. Multi-Owner Properties & Gallery Images
        // -----------------------------------------------------------------
        // Owner 2 (Chennai)
        $adyarApt = $this->upsertProperty($owner2, [
            'name' => 'Adyar Sea-Breeze 3 BHK Apartment',
            'type' => 'Apartment',
            'location' => 'Adyar, Chennai',
            'address' => 'Flat 4B, Coral Enclave, Gandhi Nagar 2nd Main Rd, Adyar, Chennai 600020',
            'bedrooms' => 3,
            'bathrooms' => 3,
            'area_sqft' => 1650,
            'furnishing' => 'Semi-Furnished (Modular Kitchen, Wardrobes, 3 ACs)',
            'monthly_rent' => 34000,
            'security_deposit' => 120000,
            'status' => 'Available',
            'is_featured' => true,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Bright, cross-ventilated 3 BHK apartment just 600m from Besant Avenue. Includes covered stilt parking, lift access, 100% power backup, and 24/7 security.',
            'amenities' => ['Covered Parking', 'Air Conditioning', 'Lift Access', 'Power Backup', '24/7 Security', 'Modular Kitchen', 'Balcony'],
        ], ['user/assets/images/prop-apartment-2.jpg', 'user/assets/images/prop-apartment-1.jpg', 'user/assets/images/prop-apartment-3.jpg']);

        $velacheryVilla = $this->upsertProperty($owner2, [
            'name' => 'Velachery Courtyard Duplex Villa',
            'type' => 'Villa',
            'location' => 'Velachery, Chennai',
            'address' => 'Villa 7, Palm Grove Avenue, Vijaya Nagar, Velachery, Chennai 600042',
            'bedrooms' => 4,
            'bathrooms' => 4,
            'area_sqft' => 2350,
            'furnishing' => 'Semi-Furnished (Wardrobes, Chimney, Inverter Backup)',
            'monthly_rent' => 42000,
            'security_deposit' => 150000,
            'status' => 'Available',
            'is_featured' => true,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Independent gated duplex villa with private garden lawn, dual car parking, and spacious family lounge near Phoenix MarketCity.',
            'amenities' => ['Covered Parking', 'Garden Lawn', 'Power Backup', '24/7 Water Supply', 'Modular Kitchen', 'Pet Friendly'],
        ], ['user/assets/images/prop-villa-1.jpg', 'user/assets/images/house.jpeg']);

        $omrStudio = $this->upsertProperty($owner2, [
            'name' => 'Thoraipakkam Executive Studio',
            'type' => 'Studio',
            'location' => 'OMR, Chennai',
            'address' => 'Unit 204, Metro Loft, Rajiv Gandhi Salai, Thoraipakkam, Chennai 600097',
            'bedrooms' => 1,
            'bathrooms' => 1,
            'area_sqft' => 560,
            'furnishing' => 'Fully Furnished (Bed, Study Desk, Fridge, AC, Wi-Fi)',
            'monthly_rent' => 16500,
            'security_deposit' => 45000,
            'status' => 'Rented',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Move-in-ready studio designed for IT professionals working along the OMR corridor. Includes high-speed fiber readiness and two-wheeler parking.',
            'amenities' => ['Two-Wheeler Parking', 'Wi-Fi Ready', 'Air Conditioning', 'Lift Access', '24/7 Security'],
        ], ['user/assets/images/prop-apartment-3.jpg', 'user/assets/images/prop-apartment-1.jpg']);

        $tNagarShop = $this->upsertProperty($owner2, [
            'name' => 'T. Nagar Ground-Floor Showroom',
            'type' => 'Shops',
            'location' => 'T. Nagar, Chennai',
            'address' => 'Shop 2, North Usman Road, T. Nagar, Chennai 600017',
            'bedrooms' => 0,
            'bathrooms' => 1,
            'area_sqft' => 780,
            'furnishing' => 'Commercial Shell with Glass Frontage & Track Lighting',
            'monthly_rent' => 38000,
            'security_deposit' => 150000,
            'status' => 'Rented',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'High-footfall retail space with wide street frontage suitable for boutique retail, pharmacy, or clinic.',
            'amenities' => ['Power Backup', '24/7 Water Supply', '24/7 Security'],
        ], ['user/assets/images/shops.jpeg']);

        // Archived property for Owner 2 (to demonstrate Archive/Restore)
        $this->upsertProperty($owner2, [
            'name' => 'Guindy Old Annex Flat',
            'type' => 'Apartment',
            'location' => 'Guindy, Chennai',
            'address' => 'Flat 1A, Race View Road, Guindy, Chennai 600032',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'area_sqft' => 980,
            'furnishing' => 'Unfurnished',
            'monthly_rent' => 19000,
            'security_deposit' => 50000,
            'status' => 'Available',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'archived_at' => now()->subDays(10),
            'description' => 'Currently undergoing interior renovation and archived from active listings.',
            'amenities' => ['Covered Parking', '24/7 Water Supply'],
        ], ['user/assets/images/prop-apartment-1.jpg']);

        // Owner 3 (Coimbatore)
        $rsPuramVilla = $this->upsertProperty($owner3, [
            'name' => 'RS Puram Heritage 3 BHK House',
            'type' => 'House',
            'location' => 'RS Puram, Coimbatore',
            'address' => 'No. 28, West Lokamanya Street, RS Puram, Coimbatore 641002',
            'bedrooms' => 3,
            'bathrooms' => 3,
            'area_sqft' => 1850,
            'furnishing' => 'Semi-Furnished (Teak Wardrobes, Modular Kitchen)',
            'monthly_rent' => 26000,
            'security_deposit' => 90000,
            'status' => 'Available',
            'is_featured' => true,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Peaceful independent family home on a tree-lined avenue in RS Puram, close to schools, parks, and Brookefields Mall.',
            'amenities' => ['Covered Parking', 'Garden Lawn', '24/7 Water Supply', 'Modular Kitchen', 'Power Backup'],
        ], ['user/assets/images/prop-house-1.jpg', 'user/assets/images/house.jpeg']);

        $raceCourseApt = $this->upsertProperty($owner3, [
            'name' => 'Race Course Parkside 2 BHK Flat',
            'type' => 'Apartment',
            'location' => 'Race Course, Coimbatore',
            'address' => 'Flat 302, Silver Oak Apartments, Thomas Park Rd, Coimbatore 641018',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'area_sqft' => 1220,
            'furnishing' => 'Semi-Furnished (Wardrobes, Geysers, Chimney)',
            'monthly_rent' => 21000,
            'security_deposit' => 65000,
            'status' => 'Available',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Well-kept 2 BHK apartment overlooking the Race Course walking track with lift, visitor parking, and round-the-clock security.',
            'amenities' => ['Covered Parking', 'Lift Access', '24/7 Security', 'Balcony', '24/7 Water Supply'],
        ], ['user/assets/images/prop-apartment-1.jpg', 'user/assets/images/prop-apartment-2.jpg']);

        $peelameduHouse = $this->upsertProperty($owner3, [
            'name' => 'Peelamedu Green Residency 2 BHK',
            'type' => 'House',
            'location' => 'Peelamedu, Coimbatore',
            'address' => '14 Bharathi Colony, Peelamedu, Coimbatore 641004',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'area_sqft' => 1150,
            'furnishing' => 'Semi-Furnished',
            'monthly_rent' => 17500,
            'security_deposit' => 50000,
            'status' => 'Rented',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Family portion near PSG Tech and Coimbatore Airport with dedicated water sump and car parking.',
            'amenities' => ['Covered Parking', '24/7 Water Supply', 'Power Backup'],
        ], ['user/assets/images/house.jpeg']);

        // Owner 4 (Trichy & Madurai)
        $thillaiShop = $this->upsertProperty($owner4, [
            'name' => 'Thillai Nagar Main Road Commercial Shop',
            'type' => 'Shops',
            'location' => 'Thillai Nagar, Trichy',
            'address' => 'Ground Floor, 11th Cross East, Thillai Nagar, Trichy 620018',
            'bedrooms' => 0,
            'bathrooms' => 1,
            'area_sqft' => 620,
            'furnishing' => 'Ready-to-Occupy Commercial Unit',
            'monthly_rent' => 22500,
            'security_deposit' => 75000,
            'status' => 'Available',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Prime corner commercial unit in Thillai Nagar ideal for consulting offices, opticals, or specialty retail.',
            'amenities' => ['Two-Wheeler Parking', 'Power Backup', '24/7 Water Supply'],
        ], ['user/assets/images/shops.jpeg']);

        $kkNagarFlat = $this->upsertProperty($owner4, [
            'name' => 'KK Nagar Skyline 2 BHK Apartment',
            'type' => 'Apartment',
            'location' => 'KK Nagar, Madurai',
            'address' => 'Flat 2A, Cauvery Residency, 80 Feet Road, KK Nagar, Madurai 625020',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'area_sqft' => 1180,
            'furnishing' => 'Semi-Furnished (Modular Kitchen, AC in Master Bedroom)',
            'monthly_rent' => 15500,
            'security_deposit' => 45000,
            'status' => 'Available',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Spacious 2 BHK apartment on 80 Feet Road, KK Nagar, walkable to parks, supermarkets, and Apollo Hospital.',
            'amenities' => ['Covered Parking', 'Lift Access', 'Air Conditioning', 'Modular Kitchen', '24/7 Water Supply'],
        ], ['user/assets/images/prop-apartment-2.jpg', 'user/assets/images/prop-apartment-1.jpg']);

        $cantonmentHouse = $this->upsertProperty($owner4, [
            'name' => 'Cantonment Officers Enclave 3 BHK',
            'type' => 'House',
            'location' => 'Cantonment, Trichy',
            'address' => 'No. 6, McDonalds Road, Cantonment, Trichy 620001',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'area_sqft' => 1600,
            'furnishing' => 'Semi-Furnished',
            'monthly_rent' => 23000,
            'security_deposit' => 70000,
            'status' => 'Rented',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Quiet residential home in Trichy Cantonment, 5 minutes from Trichy Junction.',
            'amenities' => ['Covered Parking', 'Garden Lawn', '24/7 Water Supply'],
        ], ['user/assets/images/prop-house-1.jpg']);

        // Pending Owner Listing (for Super Admin Property Oversight moderation queue)
        $this->upsertProperty($pendingOwner1, [
            'name' => 'Fairlands Garden 2 BHK Flat',
            'type' => 'Apartment',
            'location' => 'Fairlands, Salem',
            'address' => 'Flat 103, Brindavan Enclave, Fairlands, Salem 636016',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'area_sqft' => 1100,
            'furnishing' => 'Semi-Furnished',
            'monthly_rent' => 14500,
            'security_deposit' => 40000,
            'status' => 'Available',
            'is_featured' => false,
            'listing_status' => 'pending',
            'is_active' => true,
            'description' => 'Freshly painted 2 BHK flat in Fairlands awaiting platform verification.',
            'amenities' => ['Covered Parking', '24/7 Water Supply'],
        ], ['user/assets/images/prop-apartment-1.jpg']);

        // Suspended Owner Property (hidden from User Portal)
        $this->upsertProperty($suspendedOwner, [
            'name' => 'Katpadi Station View Studio',
            'type' => 'Studio',
            'location' => 'Katpadi, Vellore',
            'address' => 'No. 4, VIT Road, Katpadi, Vellore 632007',
            'bedrooms' => 1,
            'bathrooms' => 1,
            'area_sqft' => 500,
            'furnishing' => 'Furnished',
            'monthly_rent' => 9500,
            'security_deposit' => 25000,
            'status' => 'Available',
            'is_featured' => false,
            'listing_status' => 'approved',
            'is_active' => true,
            'description' => 'Compact studio near VIT campus.',
            'amenities' => ['Wi-Fi Ready'],
        ], ['user/assets/images/prop-apartment-3.jpg']);

        // -----------------------------------------------------------------
        // 4. Booking Requests across Owners
        // -----------------------------------------------------------------
        $owner1Prop = Property::forOwner($owner1->id)->where('status', 'Available')->first();
        if ($owner1Prop) {
            $this->upsertBooking($customers[0], $owner1Prop, [
                'reference_no' => 'RN-2026-4101',
                'move_in_date' => '2026-12-20',
                'rental_duration' => '11 Months',
                'message' => 'Working in Madurai IT Park. Looking to visit this weekend.',
                'status' => 'Pending',
            ]);
        }

        $bkOmrApproved = $this->upsertBooking($customers[1], $omrStudio, [
            'reference_no' => 'RN-2026-4201',
            'move_in_date' => '2026-09-01',
            'rental_duration' => '12 Months (1 Year)',
            'message' => 'Relocating to Thoraipakkam office. Ready with deposit.',
            'status' => 'Approved',
            'admin_notes' => 'Verified employment ID and approved lease.',
            'reviewed_at' => now()->subMonths(3),
        ]);

        $this->upsertBooking($customers[2], $adyarApt, [
            'reference_no' => 'RN-2026-4202',
            'move_in_date' => '2026-12-26',
            'rental_duration' => '24 Months (2 Years)',
            'message' => 'Family of four. Would like to inspect the apartment on Saturday morning.',
            'status' => 'Pending',
        ]);

        $this->upsertBooking($customers[3], $velacheryVilla, [
            'reference_no' => 'RN-2026-4203',
            'move_in_date' => '2027-01-05',
            'rental_duration' => '24 Months (2 Years)',
            'message' => 'Looking for a long-term family villa near Velachery.',
            'status' => 'Pending',
        ]);

        $this->upsertBooking($customers[4], $rsPuramVilla, [
            'reference_no' => 'RN-2026-4301',
            'move_in_date' => '2026-12-28',
            'rental_duration' => '12 Months (1 Year)',
            'message' => 'Interested in RS Puram house for family stay.',
            'status' => 'Pending',
        ]);

        $this->upsertBooking($customers[0], $raceCourseApt, [
            'reference_no' => 'RN-2026-4302',
            'move_in_date' => '2026-12-18',
            'rental_duration' => '6 Months',
            'message' => 'Short-term project assignment in Coimbatore.',
            'status' => 'Rejected',
            'admin_notes' => 'Owner prefers minimum 11-month agreement for this unit.',
            'reviewed_at' => now()->subDays(2),
        ]);

        $this->upsertBooking($customers[2], $kkNagarFlat, [
            'reference_no' => 'RN-2026-4401',
            'move_in_date' => '2026-12-22',
            'rental_duration' => '11 Months',
            'message' => 'Can we schedule a visit around 5 PM?',
            'status' => 'Pending',
        ]);

        // -----------------------------------------------------------------
        // 5. Tenants, Tenancies & Multi-Month Rent Ledger (Paid / Partial / Pending / Overdue)
        // -----------------------------------------------------------------
        // Owner 1: add historical paid cycles (2026-09, 2026-10, 2026-11) for existing active tenants so charts/reports show full 4-month history
        $this->backfillHistoricalCyclesForOwner1($owner1);

        // Owner 2 Active & Vacated Tenants + 4-month Rent Ledger
        $tOmr = $this->upsertTenantAndTenancy($owner2, $omrStudio, [
            'booking_request_id' => $bkOmrApproved->id,
            'name' => 'Divya Bharathi',
            'email' => 'divya.bharathi@gmail.com',
            'mobile' => '9789544332',
            'address' => '14 Gandhi Road, Srirangam, Trichy 620006',
            'monthly_rent' => 16500,
            'security_deposit' => 45000,
            'start_date' => '2026-09-01',
            'duration' => '12 Months (1 Year)',
            'status' => 'Active',
        ]);

        $tShop = $this->upsertTenantAndTenancy($owner2, $tNagarShop, [
            'name' => 'Sri Murugan Medicals (R. Balasubramanian)',
            'email' => 'srimuruganmeds@gmail.com',
            'mobile' => '9840099112',
            'address' => '88 West Mambalam, Chennai 600033',
            'monthly_rent' => 38000,
            'security_deposit' => 150000,
            'start_date' => '2026-06-01',
            'duration' => '36 Months (3 Years)',
            'status' => 'Active',
        ]);

        // Previous vacated tenant for Owner 2 (demonstrates tenancy history)
        $this->upsertTenantAndTenancy($owner2, $adyarApt, [
            'name' => 'Raghavan Iyer',
            'email' => 'raghavan.iyer@gmail.com',
            'mobile' => '9840554321',
            'address' => '12 Luz Church Road, Mylapore, Chennai 600004',
            'monthly_rent' => 32000,
            'security_deposit' => 100000,
            'start_date' => '2025-10-01',
            'end_date' => '2026-10-31',
            'duration' => '12 Months (1 Year)',
            'status' => 'Vacated',
        ]);

        $this->seedMonthlyLedger($tOmr, [
            ['2026-09', '2026-09-05', 16500, [['amount' => 16500, 'date' => '2026-09-04', 'method' => 'UPI', 'ref' => 'UPI-60911234']]],
            ['2026-10', '2026-10-05', 16500, [['amount' => 16500, 'date' => '2026-10-05', 'method' => 'UPI', 'ref' => 'UPI-61029981']]],
            ['2026-11', '2026-11-05', 16500, [['amount' => 16500, 'date' => '2026-11-03', 'method' => 'Bank Transfer', 'ref' => 'IMPS-883412']]],
            ['2026-12', '2026-12-05', 16500, [['amount' => 10000, 'date' => '2026-12-06', 'method' => 'UPI', 'ref' => 'UPI-61204411']]], // Partial/Overdue balance
        ]);

        $this->seedMonthlyLedger($tShop, [
            ['2026-09', '2026-09-05', 38000, [['amount' => 38000, 'date' => '2026-09-05', 'method' => 'Bank Transfer', 'ref' => 'NEFT-HDFC9011']]],
            ['2026-10', '2026-10-05', 38000, [['amount' => 38000, 'date' => '2026-10-04', 'method' => 'Bank Transfer', 'ref' => 'NEFT-HDFC9452']]],
            ['2026-11', '2026-11-05', 38000, [['amount' => 38000, 'date' => '2026-11-05', 'method' => 'Bank Transfer', 'ref' => 'NEFT-HDFC9890']]],
            ['2026-12', '2026-12-20', 38000, []], // Pending within due date
        ]);

        // Owner 3 Active & Vacated Tenants + 4-month Rent Ledger
        $tPeelamedu = $this->upsertTenantAndTenancy($owner3, $peelameduHouse, [
            'name' => 'Gokulakrishnan S',
            'email' => 'gokul.cbe@gmail.com',
            'mobile' => '9894711220',
            'address' => '55 Avinashi Road, Coimbatore 641014',
            'monthly_rent' => 17500,
            'security_deposit' => 50000,
            'start_date' => '2026-08-01',
            'duration' => '11 Months',
            'status' => 'Active',
        ]);

        $this->upsertTenantAndTenancy($owner3, $raceCourseApt, [
            'name' => 'Meenakshi Sundaram',
            'email' => 'meenakshi.s@gmail.com',
            'mobile' => '9443055661',
            'address' => '9 Gandhipuram, Coimbatore 641012',
            'monthly_rent' => 20000,
            'security_deposit' => 60000,
            'start_date' => '2025-11-01',
            'end_date' => '2026-10-31',
            'duration' => '11 Months',
            'status' => 'Vacated',
        ]);

        $this->seedMonthlyLedger($tPeelamedu, [
            ['2026-09', '2026-09-05', 17500, [['amount' => 17500, 'date' => '2026-09-05', 'method' => 'Cash', 'ref' => 'CASH-REC-09']]],
            ['2026-10', '2026-10-05', 17500, [['amount' => 17500, 'date' => '2026-10-05', 'method' => 'UPI', 'ref' => 'UPI-770123']]],
            ['2026-11', '2026-11-05', 17500, [['amount' => 17500, 'date' => '2026-11-04', 'method' => 'UPI', 'ref' => 'UPI-774510']]],
            ['2026-12', '2026-12-05', 17500, []], // Overdue
        ]);

        // Owner 4 Active Tenant + 4-month Rent Ledger
        $tCantonment = $this->upsertTenantAndTenancy($owner4, $cantonmentHouse, [
            'name' => 'Dr. Saravanan Venkat',
            'email' => 'dr.saravanan@gmail.com',
            'mobile' => '9443299881',
            'address' => '32 Woraiyur Main Road, Trichy 620003',
            'monthly_rent' => 23000,
            'security_deposit' => 70000,
            'start_date' => '2026-07-01',
            'duration' => '24 Months (2 Years)',
            'status' => 'Active',
        ]);

        $this->seedMonthlyLedger($tCantonment, [
            ['2026-09', '2026-09-05', 23000, [['amount' => 23000, 'date' => '2026-09-03', 'method' => 'Bank Transfer', 'ref' => 'NEFT-SBI3310']]],
            ['2026-10', '2026-10-05', 23000, [['amount' => 23000, 'date' => '2026-10-04', 'method' => 'Bank Transfer', 'ref' => 'NEFT-SBI3741']]],
            ['2026-11', '2026-11-05', 23000, [['amount' => 23000, 'date' => '2026-11-05', 'method' => 'UPI', 'ref' => 'UPI-990182']]],
            ['2026-12', '2026-12-18', 23000, [['amount' => 12000, 'date' => '2026-12-10', 'method' => 'UPI', 'ref' => 'UPI-993210']]], // Partial within due date
        ]);

        PlatformSetting::clearCache();
    }

    private function upsertOwner(array $data): User
    {
        $user = User::updateOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'role' => 'owner',
                'is_active' => $data['account_status'] === 'active',
                'password' => Hash::make($data['password']),
            ]
        );

        OwnerProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'business_name' => $data['business_name'],
                'owner_name' => $data['name'],
                'contact_number' => $data['mobile'],
                'public_email' => $data['public_email'],
                'city' => $data['city'],
                'address' => $data['address'],
                'account_status' => $data['account_status'],
                'approval_status' => $data['approval_status'],
                'approved_at' => $data['approval_status'] === 'approved' ? now()->subMonths(2) : null,
                'approved_by' => $data['approved_by'],
            ]
        );

        return $user;
    }

    private function upsertCustomer(string $name, string $email, string $mobile, bool $active): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'mobile' => $mobile,
                'role' => 'customer',
                'is_active' => $active,
                'password' => Hash::make('customer123'),
            ]
        );
    }

    /**
     * @param  array<int, string>  $imagePaths
     */
    private function upsertProperty(User $owner, array $attrs, array $imagePaths): Property
    {
        $property = Property::firstOrNew([
            'owner_id' => $owner->id,
            'name' => $attrs['name'],
        ]);

        $property->fill($attrs);
        $property->owner_id = $owner->id;
        $property->save();

        if (! $property->images()->exists()) {
            foreach ($imagePaths as $idx => $path) {
                PropertyImage::create([
                    'property_id' => $property->id,
                    'image_path' => $path,
                    'is_primary' => $idx === 0,
                    'sort_order' => $idx,
                ]);
            }
        }

        return $property;
    }

    private function upsertBooking(User $customer, Property $property, array $attrs): BookingRequest
    {
        return BookingRequest::updateOrCreate(
            ['reference_no' => $attrs['reference_no']],
            [
                'user_id' => $customer->id,
                'property_id' => $property->id,
                'owner_id' => $property->owner_id,
                'customer_name' => $customer->name,
                'email' => $customer->email,
                'mobile' => $customer->mobile,
                'move_in_date' => $attrs['move_in_date'],
                'rental_duration' => $attrs['rental_duration'],
                'message' => $attrs['message'] ?? null,
                'status' => $attrs['status'],
                'admin_notes' => $attrs['admin_notes'] ?? null,
                'reviewed_at' => $attrs['reviewed_at'] ?? null,
            ]
        );
    }

    private function upsertTenantAndTenancy(User $owner, Property $property, array $attrs): Tenant
    {
        $tenant = Tenant::firstOrNew([
            'owner_id' => $owner->id,
            'name' => $attrs['name'],
        ]);

        if (! $tenant->exists) {
            $tenant->fill([
                'owner_id' => $owner->id,
                'property_id' => $property->id,
                'booking_request_id' => $attrs['booking_request_id'] ?? null,
                'name' => $attrs['name'],
                'email' => $attrs['email'],
                'mobile' => $attrs['mobile'],
                'address' => $attrs['address'],
                'monthly_rent' => $attrs['monthly_rent'],
                'security_deposit' => $attrs['security_deposit'],
                'start_date' => $attrs['start_date'],
                'duration' => $attrs['duration'] ?? null,
                'end_date' => $attrs['end_date'] ?? null,
                'status' => $attrs['status'],
            ]);
            $tenant->save();

            Tenancy::create([
                'owner_id' => $owner->id,
                'property_id' => $property->id,
                'tenant_id' => $tenant->id,
                'booking_request_id' => $attrs['booking_request_id'] ?? null,
                'monthly_rent' => $attrs['monthly_rent'],
                'security_deposit' => $attrs['security_deposit'],
                'start_date' => $attrs['start_date'],
                'duration' => $attrs['duration'] ?? null,
                'end_date' => $attrs['end_date'] ?? null,
                'status' => $attrs['status'],
            ]);
        }

        return $tenant;
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: float|int, 3: array<int, array{amount: float|int, date: string, method: string, ref: string}>}>  $cycles
     */
    private function seedMonthlyLedger(Tenant $tenant, array $cycles): void
    {
        $tenancyId = $tenant->tenancies()->orderByDesc('id')->value('id');

        foreach ($cycles as [$cycle, $dueDate, $amountDue, $payments]) {
            $record = RentRecord::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'billing_cycle' => $cycle,
                ],
                [
                    'owner_id' => $tenant->owner_id,
                    'tenancy_id' => $tenancyId,
                    'property_id' => $tenant->property_id,
                    'due_date' => $dueDate,
                    'amount_due' => $amountDue,
                    'status' => 'Pending',
                ]
            );

            if (! $record->payments()->exists()) {
                foreach ($payments as $pay) {
                    RentPayment::create([
                        'owner_id' => $tenant->owner_id,
                        'recorded_by' => $tenant->owner_id,
                        'rent_record_id' => $record->id,
                        'amount' => $pay['amount'],
                        'payment_date' => $pay['date'],
                        'payment_method' => $pay['method'],
                        'reference' => $pay['ref'],
                    ]);
                }
            }

            $record->recalculateStatus();
        }
    }

    private function backfillHistoricalCyclesForOwner1(User $owner1): void
    {
        $activeTenants = Tenant::forOwner($owner1->id)
            ->with('activeTenancy')
            ->where('status', 'Active')
            ->get();

        $cycles = ['2026-09', '2026-10', '2026-11'];

        DB::transaction(function () use ($activeTenants, $cycles, $owner1) {
            foreach ($activeTenants as $idx => $tenant) {
                foreach ($cycles as $cyc) {
                    $dueDate = Carbon::createFromFormat('Y-m-d', $cyc . '-05');
                    $record = RentRecord::firstOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'billing_cycle' => $cyc,
                        ],
                        [
                            'owner_id' => $owner1->id,
                            'tenancy_id' => $tenant->activeTenancy?->id,
                            'property_id' => $tenant->property_id,
                            'due_date' => $dueDate->toDateString(),
                            'amount_due' => $tenant->monthly_rent,
                            'status' => 'Pending',
                        ]
                    );

                    if (! $record->payments()->exists()) {
                        $method = ($idx % 3 === 0) ? 'Bank Transfer' : (($idx % 2 === 0) ? 'Cash' : 'UPI');
                        RentPayment::create([
                            'owner_id' => $owner1->id,
                            'recorded_by' => $owner1->id,
                            'rent_record_id' => $record->id,
                            'amount' => $tenant->monthly_rent,
                            'payment_date' => $dueDate->copy()->subDays($idx % 3)->toDateString(),
                            'payment_method' => $method,
                            'reference' => strtoupper(str_replace(' ', '', $method)) . '-' . str_replace('-', '', $cyc) . '-' . $tenant->id,
                        ]);
                    }

                    $record->recalculateStatus();
                }
            }
        });
    }
}
