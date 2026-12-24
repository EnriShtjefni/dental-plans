<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Forms the patient filled in and signed on the clinic's tablet.
        Schema::create('patient_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30);
            $table->string('language', 2);
            // The exact wording the patient signed, so later text changes never alter a signed form.
            $table->json('document');
            // Answers by field, including the signatures (SVG paths).
            $table->json('answers');
            $table->timestamp('signed_at');
            $table->timestamps();

            $table->index(['clinic_id', 'signed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_forms');
    }
};
