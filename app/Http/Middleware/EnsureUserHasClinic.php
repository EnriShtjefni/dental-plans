<?php

namespace App\Http\Middleware;

use App\Actions\CreateClinic;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every signed-in user works inside a clinic. Users created before clinics
 * existed (or by other means) get one automatically.
 */
class EnsureUserHasClinic
{
    public function __construct(private CreateClinic $createClinic) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->clinic_id) {
            $this->createClinic->handle($user, $user->name."'s clinic");
            $user->refresh();
        }

        return $next($request);
    }
}
