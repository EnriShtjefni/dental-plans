<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcedureRequest;
use App\Models\Procedure;
use App\Support\Dental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProcedureController extends Controller
{
    public function index(Request $request): Response
    {
        $clinic = $request->user()->clinic;

        return Inertia::render('procedures/Index', [
            'procedures' => $clinic->procedures()->orderBy('sort_order')->orderBy('id')->get(),
            'currency' => $clinic->currency,
            'categories' => Dental::CATEGORIES,
            'units' => Dental::UNITS,
            'visuals' => Dental::VISUALS,
            'languages' => Dental::LANGUAGES,
        ]);
    }

    public function store(ProcedureRequest $request): RedirectResponse
    {
        $clinic = $request->user()->clinic;

        $clinic->procedures()->create([
            ...$request->procedureData(),
            'sort_order' => (int) $clinic->procedures()->max('sort_order') + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Procedure added.')]);

        return back();
    }

    public function update(ProcedureRequest $request, Procedure $procedure): RedirectResponse
    {
        Gate::authorize('update', $procedure);

        $procedure->update($request->procedureData());

        return back();
    }

    public function destroy(Procedure $procedure): RedirectResponse
    {
        Gate::authorize('delete', $procedure);

        // Plans keep their own copy of the name and price, so nothing breaks.
        $procedure->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Procedure deleted.')]);

        return back();
    }
}
