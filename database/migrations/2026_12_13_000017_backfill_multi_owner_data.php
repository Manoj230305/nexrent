<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Seed default platform settings safely (idempotent)
        $defaults = [
            ['key' => 'platform_name', 'value' => 'NexRent', 'type' => 'string'],
            ['key' => 'support_email', 'value' => config('app.contact.email', 'chiwakumar1972@gmail.com'), 'type' => 'string'],
            ['key' => 'support_phone', 'value' => config('app.contact.mobile') ?: '+91 9842694134', 'type' => 'string'],
            ['key' => 'require_owner_approval', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'require_listing_approval', 'value' => '1', 'type' => 'boolean'],
        ];

        foreach ($defaults as $setting) {
            if (! DB::table('platform_settings')->where('key', $setting['key'])->exists()) {
                DB::table('platform_settings')->insert(array_merge($setting, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 2. Locate or bootstrap the initial owner if existing records exist
        $hasExistingOwnerData = DB::table('properties')->exists()
            || DB::table('tenants')->exists()
            || DB::table('booking_requests')->exists();

        $primaryOwner = DB::table('users')->where('role', 'owner')->orderBy('id')->first();

        if (! $primaryOwner && $hasExistingOwnerData) {
            $ownerId = DB::table('users')->insertGetId([
                'name' => config('app.contact.name') ?: 'Shivakumar T K',
                'email' => 'admin@nex.com',
                'mobile' => '9842694134',
                'role' => 'owner',
                'is_active' => true,
                'password' => Hash::make('nex123'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $primaryOwner = DB::table('users')->where('id', $ownerId)->first();
        }

        // Ensure every existing owner user has an approved, active owner_profile
        $existingOwners = DB::table('users')->where('role', 'owner')->get();
        foreach ($existingOwners as $ownerUser) {
            if (! DB::table('owner_profiles')->where('user_id', $ownerUser->id)->exists()) {
                DB::table('owner_profiles')->insert([
                    'user_id' => $ownerUser->id,
                    'business_name' => $ownerUser->name . ' Rentals',
                    'owner_name' => $ownerUser->name,
                    'contact_number' => $ownerUser->mobile ?: '9842694134',
                    'public_email' => config('app.contact.email') ?: $ownerUser->email,
                    'account_status' => 'active',
                    'approval_status' => 'approved',
                    'approved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (! $primaryOwner) {
            return;
        }

        // 3. Backfill properties.owner_id
        DB::table('properties')
            ->whereNull('owner_id')
            ->update([
                'owner_id' => $primaryOwner->id,
                'listing_status' => 'approved',
                'is_active' => true,
            ]);

        // 4. Backfill booking_requests.owner_id from properties.owner_id
        $bookings = DB::table('booking_requests')->whereNull('owner_id')->get();
        foreach ($bookings as $booking) {
            $propOwnerId = DB::table('properties')->where('id', $booking->property_id)->value('owner_id');
            DB::table('booking_requests')
                ->where('id', $booking->id)
                ->update(['owner_id' => $propOwnerId ?: $primaryOwner->id]);
        }

        // 5. Backfill tenants.owner_id and create corresponding tenancies
        $tenants = DB::table('tenants')->orderBy('id')->get();
        foreach ($tenants as $tenant) {
            $ownerId = $tenant->owner_id;
            if (! $ownerId && $tenant->property_id) {
                $ownerId = DB::table('properties')->where('id', $tenant->property_id)->value('owner_id');
            }
            $ownerId = $ownerId ?: $primaryOwner->id;

            if (! $tenant->owner_id) {
                DB::table('tenants')->where('id', $tenant->id)->update(['owner_id' => $ownerId]);
            }

            if (! DB::table('tenancies')->where('tenant_id', $tenant->id)->exists()) {
                DB::table('tenancies')->insert([
                    'owner_id' => $ownerId,
                    'property_id' => $tenant->property_id,
                    'tenant_id' => $tenant->id,
                    'booking_request_id' => $tenant->booking_request_id,
                    'monthly_rent' => $tenant->monthly_rent,
                    'security_deposit' => $tenant->security_deposit,
                    'start_date' => $tenant->start_date,
                    'duration' => $tenant->duration,
                    'end_date' => $tenant->end_date,
                    'status' => $tenant->status,
                    'created_at' => $tenant->created_at ?? $now,
                    'updated_at' => $tenant->updated_at ?? $now,
                ]);
            }
        }

        // 6. Backfill rent_records.owner_id & tenancy_id
        $rentRecords = DB::table('rent_records')->get();
        foreach ($rentRecords as $rec) {
            $ownerId = $rec->owner_id;
            if (! $ownerId && $rec->property_id) {
                $ownerId = DB::table('properties')->where('id', $rec->property_id)->value('owner_id');
            }
            if (! $ownerId && $rec->tenant_id) {
                $ownerId = DB::table('tenants')->where('id', $rec->tenant_id)->value('owner_id');
            }
            $ownerId = $ownerId ?: $primaryOwner->id;

            $tenancyId = $rec->tenancy_id;
            if (! $tenancyId && $rec->tenant_id) {
                $tenancyId = DB::table('tenancies')
                    ->where('tenant_id', $rec->tenant_id)
                    ->orderByDesc('id')
                    ->value('id');
            }

            DB::table('rent_records')
                ->where('id', $rec->id)
                ->update([
                    'owner_id' => $ownerId,
                    'tenancy_id' => $tenancyId,
                ]);
        }

        // 7. Backfill rent_payments.owner_id
        $payments = DB::table('rent_payments')->whereNull('owner_id')->get();
        foreach ($payments as $pay) {
            $ownerId = DB::table('rent_records')->where('id', $pay->rent_record_id)->value('owner_id');
            if ($ownerId) {
                DB::table('rent_payments')
                    ->where('id', $pay->id)
                    ->update(['owner_id' => $ownerId]);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive data backfill migration: intentionally left as a no-op on rollback.
    }
};
