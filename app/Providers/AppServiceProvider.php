<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Process\ExecutableFinder;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerDevCommands();
    }

    /**
     * Start Mailpit with `composer run dev` when it is installed, so local mail
     * lands in its inbox at http://localhost:8025 (ADR 16). Production mail
     * uses the server's own `MAIL_*` settings.
     */
    protected function registerDevCommands(): void
    {
        if (app()->isLocal() && app()->runningInConsole() && (new ExecutableFinder)->find('mailpit') !== null) {
            // Listen on this machine only, with SMTP on the port the app sends to.
            $smtpPort = config()->integer('mail.mailers.smtp.port');
            DevCommands::register("mailpit --smtp 127.0.0.1:{$smtpPort} --listen 127.0.0.1:8025", 'mail');
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // Fail fast on N+1 queries outside production.
        Model::preventLazyLoading(! app()->isProduction());

        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(8)->uncompromised()
            : Password::min(8));

        // A token stops working as soon as its user can no longer log in (e.g. the account was revoked).
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid): bool => $isValid
                && $token->tokenable instanceof User
                && $token->tokenable->canLogIn(),
        );
    }
}
