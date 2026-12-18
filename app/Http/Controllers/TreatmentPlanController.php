<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTreatmentPlanRequest;
use App\Models\Patient;
use App\Models\TreatmentPlan;
use App\Services\PlanPdf;
use App\Services\PlanPresenter;
use App\Services\PlanRow;
use App\Support\Dental;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TreatmentPlanController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $status = in_array($status, Dental::STATUSES, true) ? $status : null;

        $plans = $request->user()->clinic->plans()
            ->with('patient')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (TreatmentPlan $plan): array => PlanRow::make($plan));

        return Inertia::render('plans/Index', [
            'plans' => $plans,
            'filters' => ['status' => $status],
        ]);
    }

    /**
     * Start a new plan for the patient. The diagnosis and X-ray of the
     * patient's latest plan are copied, so the dentist doesn't chart twice.
     */
    public function store(Request $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('update', $patient);

        $user = $request->user();
        $clinic = $user->clinic;
        $previous = $patient->plans()->latest('id')->first();

        $plan = DB::transaction(function () use ($user, $clinic, $patient, $previous): TreatmentPlan {
            $plan = $clinic->plans()->create([
                'patient_id' => $patient->id,
                'created_by' => $user->id,
                'dentist_id' => $user->id,
                'language' => $patient->language,
                'currency' => $clinic->currency,
                'chart' => $previous?->chart,
                'xray_taken_at' => $previous?->xray_taken_at,
                'valid_until' => now()->addDays(30),
                'is_preliminary' => true,
            ]);

            if ($previous?->xray_path && Storage::disk('local')->exists($previous->xray_path)) {
                $path = 'xrays/'.$clinic->id.'/'.Str::random(32).'.'.pathinfo($previous->xray_path, PATHINFO_EXTENSION);
                Storage::disk('local')->copy($previous->xray_path, $path);
                $plan->forceFill(['xray_path' => $path])->save();
            }

            $plan->visits()->create(['position' => 0]);

            return $plan;
        });

        return to_route('plans.edit', $plan);
    }

    public function edit(TreatmentPlan $plan, PlanPresenter $presenter): Response
    {
        Gate::authorize('update', $plan);

        $clinic = $plan->clinic;

        return Inertia::render('plans/Edit', [
            ...$presenter->present($plan),
            'procedures' => $clinic->procedures()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'category', 'name', 'price', 'unit', 'visual', 'video_url']),
            'dentists' => $clinic->users()->orderBy('name')->get()
                ->map(fn ($user): array => ['id' => $user->id, 'name' => $user->displayName()]),
            'currencies' => Dental::CURRENCIES,
            'clinicCurrency' => $clinic->currency,
            'rates' => [$clinic->currency => 1.0, ...($clinic->exchange_rates ?? [])],
            'translations' => collect(Dental::LANGUAGES)
                ->map(fn (string $label, string $code): array => trans('plan', [], $code)),
            'shareUrl' => $plan->shareUrl(),
        ]);
    }

    /**
     * Autosave from the editor: replaces the plan's visits and items with the
     * ones sent (ids are UUIDs generated in the browser).
     */
    public function update(UpdateTreatmentPlanRequest $request, TreatmentPlan $plan): JsonResponse
    {
        Gate::authorize('update', $plan);

        $data = $request->validated();

        DB::transaction(function () use ($plan, $data, $request): void {
            $plan->fill(Arr::only($data, [
                'title', 'language', 'currency', 'dentist_id', 'valid_until', 'xray_taken_at',
                'is_preliminary', 'patient_note', 'discount_type', 'discount_value',
            ]));
            $plan->chart = $request->chart();
            $plan->save();

            $visitIds = [];
            $itemIds = [];

            foreach ($data['visits'] as $visitPosition => $visitData) {
                $visit = $plan->visits()->firstOrNew(['id' => $visitData['id']]);
                $visit->fill([
                    ...Arr::only($visitData, ['title', 'stay_days', 'wait_value', 'wait_unit', 'notes']),
                    'position' => $visitPosition,
                ]);
                $visit->id = $visitData['id'];
                $visit->save();
                $visitIds[] = $visit->id;

                foreach ($visitData['items'] as $itemPosition => $itemData) {
                    $item = $plan->items()->firstOrNew(['id' => $itemData['id']]);
                    $item->fill([
                        ...Arr::only($itemData, [
                            'procedure_id', 'name', 'category', 'unit', 'visual', 'teeth',
                            'surfaces', 'quantity', 'unit_price', 'note',
                        ]),
                        'name' => array_filter($itemData['name'], fn ($value): bool => filled($value)),
                        'treatment_visit_id' => $visit->id,
                        'position' => $itemPosition,
                    ]);
                    $item->id = $itemData['id'];
                    $item->treatment_plan_id = $plan->id;
                    $item->save();
                    $itemIds[] = $item->id;
                }
            }

            $plan->items()->whereNotIn('id', $itemIds)->delete();
            $plan->visits()->whereNotIn('id', $visitIds)->delete();

            $plan->recalculateTotals();
            $plan->touch();
        });

        $plan->refresh();

        return response()->json([
            'saved_at' => $plan->updated_at?->toIso8601String(),
            'subtotal' => (float) $plan->subtotal,
            'total' => (float) $plan->total,
        ]);
    }

    public function destroy(TreatmentPlan $plan): RedirectResponse
    {
        Gate::authorize('delete', $plan);

        $patientId = $plan->patient_id;
        $plan->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Treatment plan deleted.')]);

        return to_route('patients.show', $patientId);
    }

    /**
     * Copy a plan, for example to offer the patient a second option.
     */
    public function duplicate(TreatmentPlan $plan): RedirectResponse
    {
        Gate::authorize('update', $plan);

        $copy = DB::transaction(function () use ($plan): TreatmentPlan {
            $plan->load('visits.items');

            $copy = $plan->replicate([
                'share_token', 'status', 'sent_at', 'first_viewed_at', 'last_viewed_at',
                'view_count', 'accepted_at', 'accepted_name', 'accepted_ip', 'xray_path',
            ]);
            $copy->title = trim(($plan->title ?: __('Treatment plan')).' ('.__('copy').')');
            $copy->status = 'draft';
            $copy->save();

            if ($plan->xray_path && Storage::disk('local')->exists($plan->xray_path)) {
                $path = 'xrays/'.$plan->clinic_id.'/'.Str::random(32).'.'.pathinfo($plan->xray_path, PATHINFO_EXTENSION);
                Storage::disk('local')->copy($plan->xray_path, $path);
                $copy->forceFill(['xray_path' => $path])->save();
            }

            foreach ($plan->visits as $visit) {
                $newVisit = $copy->visits()->create($visit->only(['position', 'title', 'stay_days', 'wait_value', 'wait_unit', 'notes']));

                foreach ($visit->items as $item) {
                    $newItem = $item->replicate(['id', 'treatment_visit_id', 'treatment_plan_id']);
                    $newItem->treatment_visit_id = $newVisit->id;
                    $newItem->treatment_plan_id = $copy->id;
                    $newItem->save();
                }
            }

            return $copy;
        });

        return to_route('plans.edit', $copy);
    }

    /**
     * Called when the dentist sends the link (WhatsApp, email or copy).
     */
    public function markSent(TreatmentPlan $plan): JsonResponse
    {
        Gate::authorize('update', $plan);

        TreatmentPlan::withoutTimestamps(fn () => $plan->forceFill([
            'sent_at' => $plan->sent_at ?? now(),
            'status' => $plan->status === 'draft' ? 'sent' : $plan->status,
        ])->save());

        return response()->json(['status' => $plan->status]);
    }

    public function pdf(Request $request, TreatmentPlan $plan, PlanPdf $pdf): BinaryFileResponse
    {
        Gate::authorize('view', $plan);

        $language = PlanPresenter::language($request->query('lang'), $plan->language);

        return response()->file($pdf->path($plan, $language), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->filename($plan, $language).'"',
        ]);
    }
}
