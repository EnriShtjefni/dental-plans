<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientRequest;
use App\Models\Patient;
use App\Models\PatientForm;
use App\Models\TreatmentPlan;
use App\Services\FormRow;
use App\Services\PlanRow;
use App\Support\Dental;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $patients = $request->user()->clinic->patients()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->withCount('plans')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('patients/Index', [
            'patients' => $patients,
            'filters' => ['search' => $search],
            'languages' => Dental::LANGUAGES,
        ]);
    }

    public function store(PatientRequest $request): RedirectResponse
    {
        $patient = $request->user()->clinic->patients()->create($request->validated());

        return to_route('patients.show', $patient);
    }

    public function show(Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        return Inertia::render('patients/Show', [
            'patient' => $patient,
            'plans' => $patient->plans()
                ->latest('updated_at')
                ->get()
                ->map(fn (TreatmentPlan $plan): array => PlanRow::make($plan)),
            'forms' => $patient->forms()
                ->select(FormRow::COLUMNS)
                ->latest('signed_at')
                ->latest('id')
                ->get()
                ->map(fn (PatientForm $form): array => FormRow::make($form, $patient->clinic)),
            'languages' => Dental::LANGUAGES,
        ]);
    }

    public function update(PatientRequest $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('update', $patient);

        $patient->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Patient saved.')]);

        return back();
    }

    public function destroy(Patient $patient): RedirectResponse
    {
        Gate::authorize('delete', $patient);

        // Delete plans one by one so their X-rays and PDFs are removed too.
        $patient->plans()->get()->each->delete();
        $patient->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Patient deleted.')]);

        return to_route('patients.index');
    }
}
