<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            // The clinic's own number that sends the reminders (connected once in the
            // sending service, e.g. InfiniReach), and whether it sends SMS or WhatsApp.
            $table->string('reminder_sender', 20)->nullable()->after('reminder_hours');
            $table->string('reminder_channel', 10)->default('sms')->after('reminder_sender');
        });
    }

    public function down(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->dropColumn(['reminder_sender', 'reminder_channel']);
        });
    }
};
