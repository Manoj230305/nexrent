<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained('properties')->restrictOnDelete();
            $table->foreignId('booking_request_id')->nullable()->constrained('booking_requests')->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('mobile', 20);
            $table->string('address', 500);
            $table->decimal('monthly_rent', 10, 2);
            $table->decimal('security_deposit', 10, 2)->default(0);
            $table->date('start_date');
            $table->string('duration', 60);
            $table->date('end_date')->nullable();
            $table->enum('status', ['Active', 'Vacated'])->default('Active')->index();
            // Enforce at DB level that a property cannot have two Active tenants simultaneously
            $table->unsignedBigInteger('active_property_id')
                ->nullable()
                ->storedAs("IF(status = 'Active', property_id, NULL)")
                ->unique('tenants_one_active_per_property');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
