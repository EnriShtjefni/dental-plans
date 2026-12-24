<?php

namespace App\Http\Controllers;

use App\Models\TreatmentPlan;
use App\Services\PlanPdf;
use App\Services\PlanPresenter;
use App\Services\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The pages the patient opens through the secret link (no login).
 */
class SharedPlanController extends Controller
{
    public function show(Request $request, string $token, PlanPresenter $presenter): Response
    {
        $plan = $this->plan($token);
        $language = PlanPresenter::language($request->query('lang'), $plan->language);

        // Count real page opens only: not previews by the clinic's own staff,
        // and not in-page Inertia visits (language switch, reload after accepting).
        if ($request->user()?->clinic_id !== $plan->clinic_id && ! $request->header('X-Inertia')) {
            $plan->recordView();
        }

        return Inertia::render('share/Plan', [
            ...$presenter->present($plan, $language, 'share'),
            'token' => $plan->share_token,
            'pdfUrl' => route('share.pdf', ['token' => $plan->share_token, 'lang' => $language]),
        ]);
    }

    /**
     * The A4 layout that headless Chrome prints to PDF.
     */
    public function printView(Request $request, string $token, PlanPresenter $presenter): Response
    {
        $plan = $this->plan($token);
        $language = PlanPresenter::language($request->query('lang'), $plan->language);
        $animationUrl = route('share.show', ['token' => $plan->share_token, 'lang' => $language]).'#animation';

        return Inertia::render('share/PlanPrint', [
            ...$presenter->present($plan, $language, 'share'),
            'animationUrl' => $animationUrl,
            'qrSvg' => QrCode::svg($animationUrl, 240),
        ]);
    }

    public function pdf(Request $request, string $token, PlanPdf $pdf): BinaryFileResponse
    {
        $plan = $this->plan($token);
        $language = PlanPresenter::language($request->query('lang'), $plan->language);

        return response()->file($pdf->path($plan, $language), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->filename($plan, $language).'"',
        ])->setPrivate();
    }

    public function xray(string $token): BinaryFileResponse
    {
        $plan = $this->plan($token);

        abort_unless($plan->xray_path && Storage::disk('local')->exists($plan->xray_path), 404);

        // Laravel sends files as "public" unless told otherwise, whatever the header says.
        return response()->file(Storage::disk('local')->path($plan->xray_path), [
            'Cache-Control' => 'max-age=86400',
        ])->setPrivate();
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $plan = $this->plan($token);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'agree' => ['accepted'],
        ]);

        if (! $plan->isAccepted()) {
            TreatmentPlan::withoutTimestamps(fn () => $plan->forceFill([
                'status' => 'accepted',
                'accepted_at' => now(),
                'accepted_name' => $data['name'],
                'accepted_ip' => $request->ip(),
            ])->save());
        }

        return back();
    }

    private function plan(string $token): TreatmentPlan
    {
        return TreatmentPlan::where('share_token', $token)->firstOrFail();
    }
}
