<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap website login. Only login and logout are enabled (see config/fortify.php).
     */
    public function boot(): void
    {
        Fortify::loginView(fn (): Response => Inertia::render('auth/login'));

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::query()
                ->active()
                ->where('email', $request->string(Fortify::username())->lower()->value())
                ->first();

            return $user !== null && Hash::check($request->string('password')->value(), (string) $user->password)
                ? $user
                : null;
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $throttleKey = Str::transliterate(Str::lower($request->string(Fortify::username())->value()).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
