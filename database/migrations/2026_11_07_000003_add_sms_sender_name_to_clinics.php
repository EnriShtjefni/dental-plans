<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            // Name shown to patients as the SMS sender instead of a number, e.g. "SmileTirana".
            $table->string('sms_sender_name', 11)->nullable()->after('reminder_channel');
        });
    }

    public function down(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->dropColumn('sms_sender_name');
        });
    }
};
