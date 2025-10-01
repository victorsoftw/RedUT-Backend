<?php

namespace App\Providers;

use App\Listeners\GenerateMatriculaAfterVerification;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Verified;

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
        // ... tu código existente

        // Registrar listener para el evento Verified (verificación de email)
        Event::listen(Verified::class, function ($event) {
            (new GenerateMatriculaAfterVerification())->handle($event);
        });
    }
}
