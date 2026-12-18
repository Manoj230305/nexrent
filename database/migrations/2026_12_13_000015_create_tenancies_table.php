<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('booking_request_id')->nullable()->constrained('booking_requests')->nullOnDelete();
            $table->decimal('monthly_rent', 10, 2);
            $table->decimal('security_deposit', 10, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->string('duration', 60)->nullable();
            $table->date('end_date')->nullable();
            $table->enum('status', ['Active', 'Vacated'])->default('Active')->index();
            $table->unsignedBigInteger('active_property_id')
                ->nullable()
                ->storedAs("IF(status = 'Active', property_id, NULL)")
                ->unique('tenancies_one_active_per_property');
            $table->timestamps();

            $table->index(['owner_id', 'status'], 'tenancies_owner_status_idx');
            $table->index(['tenant_id', 'status'], 'tenancies_tenant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenancies');
    }
};
