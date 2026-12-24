<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientFormRequest;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PatientForm;
use App\Models\TreatmentItem;
use App\Models\TreatmentPlan;
use App\Services\FormRow;
use App\Support\Dental;
use App\Support\FormTemplate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Medical history and consent forms. The patient reads, fills in and signs
 * them on the clinic's tablet, with the dentist's help.
 */
class PatientFormController extends Controller
{
    public function index(Request $request): Response
    {
        $clinic = $request->user()->clinic;
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('forms/Index', [
            'forms' => $clinic->forms()
                ->select(FormRow::COLUMNS)
                ->with('patient')
                ->when($search !== '', fn (Builder $query) => $query->whereHas(
                    'patient',
                    fn (Builder $query) => $query->whereRaw("concat(first_name, ' ', last_name) like ?", ["%{$search}%"]),
                ))
                ->latest('signed_at')
                ->latest('id')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (PatientForm $form): array => FormRow::make($form, $clinic)),
            'filters' => ['search' => $search],
            'patients' => fn () => $clinic->patients()->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'first_name', 'last_name', 'birth_date'])
                ->map(fn (Patient $patient): array => [
                    'id' => $patient->id,
                    'name' => $patient->full_name,
                    'birth_date' => $patient->birth_date?->toDateString(),
                ]),
            'languages' => Dental::LANGUAGES,
        ]);
    }

    /**
     * The page handed to the patient on the tablet.
     */
    public function create(Request $request, Patient $patient, string $type): Response
    {
        Gate::authorize('update', $patient);

        $clinic = $patient->clinic;

        return Inertia::render('tablet/Form', [
            'type' => $type,
            'patient' => $patient->only(['id', 'first_name']),
            'clinic' => $this->letterhead($clinic),
            'documents' => FormTemplate::documents($type),
            'texts' => collect(Dental::LANGUAGES)->map(fn (string $label, string $code): array => [
                ...trans('forms.tablet', [], $code),
                ...Arr::only(trans('plan', [], $code), ['upper_jaw', 'lower_jaw']),
            ]),
            'language' => $patient->language,
            'languages' => Dental::LANGUAGES,
            'known' => [
                'full_name' => $patient->full_name,
                'birth_date' => $patient->birth_date?->toDateString(),
                'phone' => $patient->phone,
                'dentist' => $request->user()->displayName(),
            ],
            'treatments' => $type === 'consent' ? $this->plannedTreatments($patient) : [],
            'today' => now($clinic->timezone)->toDateString(),
        ]);
    }

    /**
     * Save the signed form. Answers in JSON: after a lost login the page then gets
     * an error to show, not a redirect that throws away what the patient wrote.
     */
    public function store(PatientFormRequest $request, Patient $patient, string $type): JsonResponse
    {
        $language = $request->validated('language');
        $answers = $request->validated('answers');

        $form = DB::transaction(function () use ($request, $patient, $type, $language, $answers): PatientForm {
            // Complete the patient's record, without changing what the clinic already wrote.
            $patient->update([
                'birth_date' => $patient->birth_date ?? $answers['birth_date'],
                'phone' => $patient->phone ?? $answers['phone'] ?? null,
            ]);

            return $patient->clinic->forms()->create([
                'patient_id' => $patient->id,
                'created_by' => $request->user()->id,
                'type' => $type,
                'language' => $language,
                'document' => FormTemplate::document($type, $language),
                'answers' => $answers,
                'signed_at' => now(),
            ]);
        });

        return response()->json(['id' => $form->id], 201);
    }

    public function show(PatientForm $form): Response
    {
        Gate::authorize('view', $form);

        $form->load('patient');

        return Inertia::render('forms/Show', [
            'form' => [
                ...FormRow::make($form, $form->clinic),
                'answers' => $form->answers,
            ],
            // As signed, plus the other languages so the clinic can read a form in its own.
            'documents' => [...FormTemplate::documents($form->type), $form->language => $form->document],
            'clinic' => $this->letterhead($form->clinic),
            'languages' => Dental::LANGUAGES,
        ]);
    }

    public function destroy(PatientForm $form): RedirectResponse
    {
        Gate::authorize('delete', $form);

        $form->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Form deleted.')]);

        return to_route('patients.show', $form->patient_id);
    }

    /**
     * @return array<string, string|null>
     */
    private function letterhead(Clinic $clinic): array
    {
        return [
            'name' => $clinic->name,
            'logo_url' => $clinic->logoUrl(),
            'brand_color' => $clinic->brand_color,
        ];
    }

    /**
     * Treatments of the plan the patient accepted or the clinic edited last,
     * to fill in "Proposed treatment" on the consent form.
     *
     * @return list<array{name: array<string, string>, teeth: list<int>}>
     */
    private function plannedTreatments(Patient $patient): array
    {
        $plan = $patient->plans()->has('items')->with('visits.items')->get()
            ->sortByDesc(fn (TreatmentPlan $plan): int => (int) max(
                $plan->accepted_at?->getTimestamp(),
                $plan->updated_at?->getTimestamp(),
            ))
            ->first();

        if ($plan === null) {
            return [];
        }

        return array_values($plan->visits->flatMap->items
            ->map(fn (TreatmentItem $item): array => ['name' => $item->name, 'teeth' => $item->teeth ?? []])
            ->all());
    }
}
