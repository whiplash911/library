<?php

namespace App\Http\Middleware;

use App\Actions\BuildReservationState;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
    protected $rootView = 'app';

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
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'auth' => [
                'user' => $request->user()?->only('id', 'first_name', 'last_name', 'full_name'),
            ],
            // The member's reservation cart and limits, for the Reserve buttons and the header panel.
            'reservation' => fn (): ?array => $request->user() !== null && Gate::allows('create', Reservation::class)
                ? app(BuildReservationState::class)->handle($request->user(), $request)
                : null,
            'library' => [
                'phone' => config('library.phone'),
                'address' => config('library.address'),
                'openingHours' => config('library.opening_hours'),
            ],
            'locale' => app()->getLocale(),
            'supportedLocales' => config('app.supported_locales'),
            'translations' => $this->translations(app()->getLocale()),
        ];
    }

    /**
     * The frontend strings for a locale, from `lang/{locale}.json`. Keys are the
     * English text, so English needs no file.
     *
     * @return array<string, string>
     */
    private function translations(string $locale): array
    {
        $path = lang_path("{$locale}.json");

        if (! is_file($path)) {
            return [];
        }

        /** @var array<string, string> */
        return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }
}
