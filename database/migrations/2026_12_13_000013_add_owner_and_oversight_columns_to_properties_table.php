<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
            $table->enum('listing_status', ['pending', 'approved', 'rejected'])->default('approved')->after('is_featured')->index();
            $table->boolean('is_active')->default(true)->after('listing_status')->index();
            $table->text('listing_rejection_reason')->nullable()->after('is_active');
            $table->timestamp('listing_reviewed_at')->nullable()->after('listing_rejection_reason');
            $table->foreignId('listing_reviewed_by')->nullable()->after('listing_reviewed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->after('amenities')->index();

            $table->index(['owner_id', 'status', 'archived_at'], 'properties_owner_status_archived_idx');
            $table->index(['listing_status', 'is_active', 'status'], 'properties_visibility_idx');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex('properties_owner_status_archived_idx');
            $table->dropIndex('properties_visibility_idx');
            $table->dropForeign(['owner_id']);
            $table->dropForeign(['listing_reviewed_by']);
            $table->dropColumn([
                'owner_id',
                'listing_status',
                'is_active',
                'listing_rejection_reason',
                'listing_reviewed_at',
                'listing_reviewed_by',
                'archived_at',
            ]);
        });
    }
};
