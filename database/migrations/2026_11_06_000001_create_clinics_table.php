<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_path')->nullable();
            $table->string('brand_color', 7)->default('#0f766e');
            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->json('exchange_rates')->nullable();
            $table->string('default_language', 2)->default('en');
            // Patient-facing texts, one entry per language: {"en": "...", "it": "..."}
            $table->json('welcome_text')->nullable();
            $table->json('about_text')->nullable();
            $table->json('warranty_text')->nullable();
            $table->json('payment_text')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('clinic_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('title', 20)->nullable()->after('name');
            $table->string('license_number', 50)->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('clinic_id');
            $table->dropColumn(['title', 'license_number']);
        });

        Schema::dropIfExists('clinics');
    }
};
