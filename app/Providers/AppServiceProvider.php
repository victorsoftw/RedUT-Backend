<?php

namespace App\Providers;

use App\Listeners\GenerateMatriculaAfterVerification;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Verified;
use App\Models\User;
use App\Observers\UserObserver;
use App\Models\GlobalMessage;
use App\Observers\GlobalMessageObserver;
use App\Events\UserGeneratedNotification;
use App\Listeners\SaveNotificationListener;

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
        GlobalMessage::observe(GlobalMessageObserver::class);

        User::observe(UserObserver::class);

        // Registrar listener para el evento Verified (verificación de email)
        Event::listen(Verified::class, function ($event) {
            (new GenerateMatriculaAfterVerification())->handle($event);
        });

        // Registrar listener global para las notificaciones
        Event::listen(UserGeneratedNotification::class, SaveNotificationListener::class);
    }
}
