<?php

namespace Database\Seeders;

use App\Models\OwnerProfile;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RentNestSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin Account (NexGenDev Platform Owner)
        User::updateOrCreate(
            ['email' => 'superadmin@nex.com'],
            [
                'name' => 'NexGenDev Super Admin',
                'mobile' => '9842694134',
                'role' => 'super_admin',
                'is_active' => true,
                'password' => Hash::make('rent123'),
            ]
        );

        // Initial Property Owner / Admin Account
        $owner = User::updateOrCreate(
            ['email' => 'admin@nex.com'],
            [
                'name' => 'Shivakumar T K',
                'mobile' => '9842694134',
                'role' => 'owner',
                'is_active' => true,
                'password' => Hash::make('nex123'),
            ]
        );

        OwnerProfile::updateOrCreate(
            ['user_id' => $owner->id],
            [
                'business_name' => 'Shivakumar Rentals',
                'owner_name' => 'Shivakumar T K',
                'contact_number' => '9842694134',
                'public_email' => config('app.contact.email', 'chiwakumar1972@gmail.com'),
                'city' => 'Madurai',
                'account_status' => 'active',
                'approval_status' => 'approved',
                'approved_at' => now(),
            ]
        );

        // Platform Settings Defaults
        $defaults = [
            ['platform_name', 'NexRent', 'string'],
            ['support_email', config('app.contact.email', 'chiwakumar1972@gmail.com'), 'string'],
            ['support_phone', '+91 9842694134', 'string'],
            ['require_owner_approval', '1', 'boolean'],
            ['require_listing_approval', '1', 'boolean'],
        ];

        foreach ($defaults as [$key, $value, $type]) {
            PlatformSetting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'type' => $type]
            );
        }
    }
}
