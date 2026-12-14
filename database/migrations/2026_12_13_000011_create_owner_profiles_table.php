<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('business_name');
            $table->string('owner_name');
            $table->string('contact_number', 20);
            $table->string('public_email')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('city', 120)->nullable();
            $table->enum('account_status', ['active', 'suspended'])->default('active')->index();
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['approval_status', 'account_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_profiles');
    }
};
