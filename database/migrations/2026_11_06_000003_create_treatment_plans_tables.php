<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dentist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title')->nullable();
            $table->string('status', 10)->default('draft');
            $table->string('language', 2)->default('en');
            $table->string('currency', 3)->default('EUR');
            $table->string('xray_path')->nullable();
            $table->date('xray_taken_at')->nullable();
            // Diagnosis per tooth, keyed by FDI number: {"16": {"conditions": ["missing"]}}
            $table->json('chart')->nullable();
            $table->text('patient_note')->nullable();
            $table->string('discount_type', 7)->default('amount');
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->boolean('is_preliminary')->default(true);
            $table->date('valid_until')->nullable();
            $table->string('share_token', 64)->unique();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('first_viewed_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamp('accepted_at')->nullable();
            $table->string('accepted_name')->nullable();
            $table->string('accepted_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'status']);
        });

        // Visits and items use client-generated UUIDs so the editor can autosave
        // without waiting for server-assigned ids.
        Schema::create('treatment_visits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('treatment_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('title')->nullable();
            $table->unsignedSmallInteger('stay_days')->nullable();
            $table->unsignedSmallInteger('wait_value')->nullable();
            $table->string('wait_unit', 6)->default('months');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('treatment_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('treatment_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('treatment_visit_id')->constrained('treatment_visits')->cascadeOnDelete();
            $table->foreignId('procedure_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            // Snapshot of the procedure name in every language at the time it was added.
            $table->json('name');
            $table->string('category', 30)->nullable();
            $table->string('unit', 10)->default('tooth');
            $table->string('visual', 20)->default('none');
            $table->json('teeth')->nullable();
            $table->json('surfaces')->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_items');
        Schema::dropIfExists('treatment_visits');
        Schema::dropIfExists('treatment_plans');
    }
};
