<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('property_id')->constrained('users')->cascadeOnDelete();
            $table->index(['owner_id', 'status', 'created_at'], 'booking_requests_owner_status_idx');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
            $table->index(['owner_id', 'status'], 'tenants_owner_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropIndex('booking_requests_owner_status_idx');
            $table->dropForeign(['owner_id']);
            $table->dropColumn('owner_id');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex('tenants_owner_status_idx');
            $table->dropForeign(['owner_id']);
            $table->dropColumn('owner_id');
        });
    }
};
