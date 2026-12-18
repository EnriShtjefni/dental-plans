<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->string('timezone', 40)->default('Europe/Tirane')->after('default_language');
            // Used to complete local phone numbers, e.g. "069 123 4567" → +355 69 123 4567.
            $table->string('phone_prefix', 6)->default('+355')->after('timezone');
            $table->boolean('reminders_enabled')->default(true)->after('phone_prefix');
            // Hours before the appointment when reminders are sent, e.g. [24, 2].
            $table->json('reminder_hours')->nullable()->after('reminders_enabled');
            // Reminder message per language (empty = default text).
            $table->json('reminder_text')->nullable()->after('payment_text');
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('phone', 40);
            $table->string('language', 2)->default('en');
            // Stored in UTC; shown in the clinic's time zone.
            $table->timestamp('starts_at');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->string('reason')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 10)->default('scheduled');
            $table->timestamps();

            $table->index(['clinic_id', 'starts_at']);
        });

        Schema::create('appointment_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->timestamp('send_at');
            // pending → sending → sent | failed | skipped
            $table->string('status', 10)->default('pending');
            $table->string('channel', 20)->nullable();
            $table->string('to', 40)->nullable();
            $table->text('message')->nullable();
            $table->string('provider_id')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'send_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_reminders');
        Schema::dropIfExists('appointments');

        Schema::table('clinics', function (Blueprint $table) {
            $table->dropColumn(['timezone', 'phone_prefix', 'reminders_enabled', 'reminder_hours', 'reminder_text']);
        });
    }
};
