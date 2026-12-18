<?php

namespace App\Services;

use App\Models\TreatmentPlan;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;
use Spatie\Browsershot\Enums\Polling;

/**
 * Turns the printable plan page into a PDF with headless Chrome.
 *
 * Chrome opens the print page (the same Vue components as the patient page),
 * waits until the charts and images are ready, and prints it to A4.
 * The PDF is cached until the plan changes.
 */
class PlanPdf
{
    public function path(TreatmentPlan $plan, string $language): string
    {
        $disk = Storage::disk('local');
        $version = $plan->updated_at?->format('YmdHis') ?? 'new';
        $file = "pdfs/plan-{$plan->id}-{$language}-{$version}.pdf";

        if (! $disk->exists($file)) {
            $this->forget($plan);
            $disk->makeDirectory('pdfs');

            $this->browsershot(route('share.print', ['token' => $plan->share_token, 'lang' => $language]))
                ->savePdf($disk->path($file));
        }

        return $disk->path($file);
    }

    /**
     * Delete every cached PDF of the plan.
     */
    public function forget(TreatmentPlan $plan): void
    {
        $disk = Storage::disk('local');

        foreach ($disk->files('pdfs') as $old) {
            if (str_starts_with(basename($old), "plan-{$plan->id}-")) {
                $disk->delete($old);
            }
        }
    }

    public function filename(TreatmentPlan $plan, string $language): string
    {
        $name = $plan->patient->full_name.' - '.trans('plan.your_treatment_plan', [], $language);

        return str_replace(['/', '\\', '"'], '-', $name).'.pdf';
    }

    private function browsershot(string $url): Browsershot
    {
        $shot = Browsershot::url($url)
            ->format('A4')
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->emulateMedia('print')
            ->waitForFunction('window.__planReady === true', Polling::RequestAnimationFrame, 30000)
            ->timeout(120);

        $config = config('services.browsershot');

        if (! empty($config['chrome_path'])) {
            $shot->setChromePath($config['chrome_path']);
        }

        if (! empty($config['node_binary'])) {
            $shot->setNodeBinary($config['node_binary']);
        }

        if (! empty($config['npm_binary'])) {
            $shot->setNpmBinary($config['npm_binary']);
        }

        if (! empty($config['no_sandbox'])) {
            $shot->noSandbox();
        }

        return $shot;
    }
}
