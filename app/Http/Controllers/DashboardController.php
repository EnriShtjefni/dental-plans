<?php

namespace App\Http\Controllers;

use App\Models\TreatmentPlan;
use App\Services\PlanRow;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $clinic = $request->user()->clinic;
        $plans = fn () => $clinic->plans();

        return Inertia::render('Dashboard', [
            'stats' => [
                'patients' => $clinic->patients()->count(),
                'plans_this_month' => $plans()->where('created_at', '>=', now()->startOfMonth())->count(),
                'sent' => $plans()->whereNotNull('sent_at')->count(),
                'viewed' => $plans()->whereNotNull('first_viewed_at')->count(),
                'accepted' => $plans()->whereNotNull('accepted_at')->count(),
                // Plans can be in different currencies, so totals are grouped by currency.
                'accepted_value' => $plans()->whereNotNull('accepted_at')
                    ->selectRaw('currency, SUM(total) as total')
                    ->groupBy('currency')
                    ->pluck('total', 'currency')
                    ->map(fn ($total): float => (float) $total),
            ],
            'recentPlans' => $plans()->with('patient')
                ->latest('updated_at')
                ->limit(8)
                ->get()
                ->map(fn (TreatmentPlan $plan): array => PlanRow::make($plan)),
        ]);
    }
}
