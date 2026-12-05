<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use App\Models\ContactSubmission;
use App\Services\Portal\IdPortalClient;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'admin-app';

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
        $user = $request->user();

        // Both portal props read one lookup, so a slow ID costs its timeouts once per request.
        $portal = null;
        /** @return array{apps: array<mixed>, categories: array<mixed>} */
        $portalFor = function () use ($user, &$portal): array {
            return $portal ??= $user === null
                ? ['apps' => [], 'categories' => []]
                : app(IdPortalClient::class)->appsFor($user);
        };

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $user ? ['name' => $user->name, 'email' => $user->email] : null,
            ],
            'counts' => [
                'unread' => fn () => $user ? ContactSubmission::whereNull('read_at')->count() : 0,
                'unreadBookings' => fn () => $user ? Booking::whereNull('read_at')->count() : 0,
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
            ],
            'portalApps' => fn () => $portalFor()['apps'],
            'portalCategories' => fn () => $portalFor()['categories'],
        ];
    }
}
