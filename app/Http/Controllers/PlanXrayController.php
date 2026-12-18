<?php

namespace App\Http\Controllers;

use App\Models\TreatmentPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Imagick;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * The panoramic X-ray (OPG) of a plan. Files are private and only served to
 * the clinic or through the patient's secret link.
 */
class PlanXrayController extends Controller
{
    public function show(TreatmentPlan $plan): BinaryFileResponse
    {
        Gate::authorize('view', $plan);

        abort_unless($plan->xray_path && Storage::disk('local')->exists($plan->xray_path), 404);

        return response()->file(Storage::disk('local')->path($plan->xray_path), [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function store(Request $request, TreatmentPlan $plan): JsonResponse
    {
        Gate::authorize('update', $plan);

        $request->validate([
            'xray' => ['required', 'file', 'max:25600', 'mimes:jpg,jpeg,png,webp,tif,tiff,bmp'],
        ]);

        $path = $this->storeAsBrowserImage($request->file('xray'), $plan);

        if ($plan->xray_path) {
            Storage::disk('local')->delete($plan->xray_path);
        }

        $plan->forceFill([
            'xray_path' => $path,
            'xray_taken_at' => $plan->xray_taken_at ?? now()->toDateString(),
        ])->save();

        return response()->json([
            'url' => route('plans.xray.show', ['plan' => $plan->id, 'v' => substr(md5($path), 0, 8)]),
            'xray_taken_at' => $plan->xray_taken_at?->toDateString(),
        ]);
    }

    public function destroy(TreatmentPlan $plan): JsonResponse
    {
        Gate::authorize('update', $plan);

        if ($plan->xray_path) {
            Storage::disk('local')->delete($plan->xray_path);
        }

        $plan->forceFill(['xray_path' => null])->save();

        return response()->json(['url' => null]);
    }

    /**
     * Browsers cannot show TIFF or BMP, which many X-ray programs export,
     * so those are converted to JPEG.
     */
    private function storeAsBrowserImage(UploadedFile $file, TreatmentPlan $plan): string
    {
        $directory = 'xrays/'.$plan->clinic_id;
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, ['tif', 'tiff', 'bmp'], true) && class_exists(Imagick::class)) {
            try {
                $image = new Imagick($file->getRealPath());
                $image->setIteratorIndex(0);
                $image->setImageFormat('jpeg');
                $image->setImageCompressionQuality(90);

                $path = $directory.'/'.Str::random(32).'.jpg';
                Storage::disk('local')->put($path, $image->getImageBlob());
                $image->clear();

                return $path;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $path = $file->storeAs($directory, Str::random(32).'.'.($extension ?: 'jpg'), 'local');

        if ($path === false) {
            throw new RuntimeException('The X-ray could not be saved.');
        }

        return $path;
    }
}
