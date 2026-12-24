<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * "Back" shows pages from the browser's own history, without asking the server. So that nobody sees patient
     * data that way after logging out (or when the session has expired), pages are encrypted in the history while
     * somebody is signed in, and the first page after that, usually the login page, throws away the key.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $signedIn = $request->user() !== null;

        // Browsers send this header only where they can also encrypt: on https and on localhost.
        // Anywhere else encrypting would fail, and pages would no longer open.
        Inertia::encryptHistory($signedIn && $request->hasHeader('Sec-Fetch-Site'));

        // Only when a page is opened: otherwise logging in would clear the history of whoever just signed in.
        if (! $signedIn && $request->isMethod('GET')) {
            Inertia::clearHistory();
        }

        $response = parent::handle($request, $next);

        // The browser must not keep anything elsewhere either: no pages, X-rays or PDFs.
        if ($signedIn) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
