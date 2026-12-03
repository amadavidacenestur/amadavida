<?php

namespace App\Providers;

use App\Http\Controllers\PlatformNotificationController;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use NotificationChannels\WebPush\Events\NotificationFailed;
use NotificationChannels\WebPush\Events\NotificationSent;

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

        Event::listen(function (Login $event): void {
            if ($event->guard === 'web' && $event->user instanceof User && ! Auth::guard('web')->viaRemember()) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        Event::listen(function (NotificationSent $event): void {
            if (data_get($event->message->toArray(), 'data.test') === true) {
                Log::info('Web push provider accepted a test notification', [
                    'provider_host' => parse_url($event->subscription->endpoint, PHP_URL_HOST),
                    'status' => $event->report->getResponse()?->getStatusCode(),
                ]);
            }
        });

        Event::listen(function (NotificationFailed $event): void {
            Log::warning('Web push provider rejected a notification', [
                'provider_host' => parse_url($event->subscription->endpoint, PHP_URL_HOST),
                'status' => $event->report->getResponse()?->getStatusCode(),
                'expired' => $event->report->isSubscriptionExpired(),
            ]);
        });

        Event::listen(function (Logout $event): void {
            $request = request();
            if (! $event->user instanceof User || ! $request->hasSession()) {
                return;
            }

            $endpoint = $request->session()->pull(PlatformNotificationController::PUSH_ENDPOINT_SESSION_KEY);
            if (is_string($endpoint)) {
                $event->user->deletePushSubscription($endpoint);
            }
        });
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

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
