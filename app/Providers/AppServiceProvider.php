<?php

namespace App\Providers;

use App\Listeners\GenerateMatriculaAfterVerification;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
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
        // Forzar HTTPS en producción (detrás de proxies como Railway / Cloudflare)
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        GlobalMessage::observe(GlobalMessageObserver::class);

        User::observe(UserObserver::class);

        // Registrar listener para el evento Verified (verificación de email)
        Event::listen(Verified::class, function ($event) {
            (new GenerateMatriculaAfterVerification())->handle($event);
        });

        // Registrar listener global para las notificaciones
        Event::listen(UserGeneratedNotification::class, SaveNotificationListener::class);

        // ── C4: Gates de acceso según tipo de administrador ───────────────────
        // Los superadmins (rol_id=1) siempre pueden.
        // Los admins universitarios (tipo_admin='universidad') NO pueden eliminar
        // permanentemente; solo pueden suspender/restaurar.
        Gate::define('delete-user-permanent', function (User $user): bool {
            if ($user->rol_id === 1) {
                return true;          // superadmin: acceso total
            }

            if ($user->rol_id === 2) {
                // Admin RedUT puede; admin universitario no puede
                return $user->tipo_admin !== 'universidad';
            }

            return false;
        });
    }
}
