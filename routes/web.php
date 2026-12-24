<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientFormController;
use App\Http\Controllers\PlanXrayController;
use App\Http\Controllers\ProcedureController;
use App\Http\Controllers\ReminderPreviewController;
use App\Http\Controllers\SharedPlanController;
use App\Http\Controllers\TreatmentPlanController;
use App\Http\Middleware\EnsureUserHasClinic;
use App\Support\FormTemplate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome', ['t' => trans('plan', [], 'en')]))->name('home');

// Clinic side (dentists and staff).
Route::middleware(['auth', 'verified', EnsureUserHasClinic::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('patients', [PatientController::class, 'index'])->name('patients.index');
    Route::post('patients', [PatientController::class, 'store'])->name('patients.store');
    Route::get('patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
    Route::put('patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    Route::delete('patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');

    Route::post('patients/{patient}/plans', [TreatmentPlanController::class, 'store'])->name('plans.store');
    Route::get('plans', [TreatmentPlanController::class, 'index'])->name('plans.index');
    Route::get('plans/{plan}/edit', [TreatmentPlanController::class, 'edit'])->name('plans.edit');
    Route::put('plans/{plan}', [TreatmentPlanController::class, 'update'])->name('plans.update');
    Route::delete('plans/{plan}', [TreatmentPlanController::class, 'destroy'])->name('plans.destroy');
    Route::post('plans/{plan}/duplicate', [TreatmentPlanController::class, 'duplicate'])->name('plans.duplicate');
    Route::post('plans/{plan}/sent', [TreatmentPlanController::class, 'markSent'])->name('plans.sent');
    Route::get('plans/{plan}/pdf', [TreatmentPlanController::class, 'pdf'])->name('plans.pdf');

    Route::get('plans/{plan}/xray', [PlanXrayController::class, 'show'])->name('plans.xray.show');
    Route::post('plans/{plan}/xray', [PlanXrayController::class, 'store'])->name('plans.xray.store');
    Route::delete('plans/{plan}/xray', [PlanXrayController::class, 'destroy'])->name('plans.xray.destroy');

    // Forms the patient fills in and signs on the clinic's tablet.
    Route::get('forms', [PatientFormController::class, 'index'])->name('forms.index');
    Route::get('patients/{patient}/forms/{type}', [PatientFormController::class, 'create'])->whereIn('type', FormTemplate::TYPES)->name('forms.create');
    Route::post('patients/{patient}/forms/{type}', [PatientFormController::class, 'store'])->whereIn('type', FormTemplate::TYPES)->name('forms.store');
    Route::get('forms/{form}', [PatientFormController::class, 'show'])->name('forms.show');
    Route::delete('forms/{form}', [PatientFormController::class, 'destroy'])->name('forms.destroy');

    Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::put('appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
    Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');
    Route::post('appointments/{appointment}/remind', [AppointmentController::class, 'remind'])->name('appointments.remind');
    Route::post('reminders/preview', [ReminderPreviewController::class, 'preview'])->name('reminders.preview');
    Route::post('reminders/test', [ReminderPreviewController::class, 'test'])->middleware('throttle:5,1')->name('reminders.test');

    Route::get('price-list', [ProcedureController::class, 'index'])->name('procedures.index');
    Route::post('price-list', [ProcedureController::class, 'store'])->name('procedures.store');
    Route::patch('price-list/{procedure}', [ProcedureController::class, 'update'])->name('procedures.update');
    Route::delete('price-list/{procedure}', [ProcedureController::class, 'destroy'])->name('procedures.destroy');
});

// Patient side: opened through the secret link the clinic sends (no login).
Route::prefix('p/{token}')->where(['token' => '[A-Za-z0-9]{40}'])->group(function () {
    Route::get('/', [SharedPlanController::class, 'show'])->name('share.show');
    Route::get('print', [SharedPlanController::class, 'printView'])->name('share.print');
    Route::get('pdf', [SharedPlanController::class, 'pdf'])->name('share.pdf');
    Route::get('xray', [SharedPlanController::class, 'xray'])->name('share.xray');
    Route::post('accept', [SharedPlanController::class, 'accept'])->middleware('throttle:10,1')->name('share.accept');
});

require __DIR__.'/settings.php';
