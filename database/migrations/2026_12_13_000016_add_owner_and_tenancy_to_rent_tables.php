<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rent_records', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tenancy_id')->nullable()->after('tenant_id')->constrained('tenancies')->nullOnDelete();
            $table->index(['owner_id', 'billing_cycle', 'status'], 'rent_records_owner_cycle_status_idx');
        });

        Schema::table('rent_payments', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->after('owner_id')->constrained('users')->nullOnDelete();
            $table->index(['owner_id', 'payment_date'], 'rent_payments_owner_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('rent_records', function (Blueprint $table) {
            $table->dropIndex('rent_records_owner_cycle_status_idx');
            $table->dropForeign(['owner_id']);
            $table->dropForeign(['tenancy_id']);
            $table->dropColumn(['owner_id', 'tenancy_id']);
        });

        Schema::table('rent_payments', function (Blueprint $table) {
            $table->dropIndex('rent_payments_owner_date_idx');
            $table->dropForeign(['owner_id']);
            $table->dropForeign(['recorded_by']);
            $table->dropColumn(['owner_id', 'recorded_by']);
        });
    }
};
