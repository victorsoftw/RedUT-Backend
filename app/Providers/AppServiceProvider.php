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

        // ── Límites de peticiones en rutas públicas ──────────────────────────────
        // Por correo (y no solo por IP): en la universidad cientos de estudiantes
        // comparten la misma IP pública, y un límite solo por IP los bloquearía a todos.
        \Illuminate\Support\Facades\RateLimiter::for('login', fn (\Illuminate\Http\Request $r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by('login|' . strtolower((string) $r->input('email')) . '|' . $r->ip()),
            \Illuminate\Cache\RateLimiting\Limit::perMinute(300)->by('login-ip|' . $r->ip()),
        ]);

        // Rutas que envían correo (registro, reenviar verificación, olvidé mi contraseña):
        // evita gastar la cuota diaria de correos o usar RedUT para mandar spam.
        \Illuminate\Support\Facades\RateLimiter::for('email-send', fn (\Illuminate\Http\Request $r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(3)->by('mail|' . strtolower((string) $r->input('email'))),
            \Illuminate\Cache\RateLimiting\Limit::perHour(20)->by('mail-h|' . strtolower((string) $r->input('email'))),
            \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by('mail-ip|' . $r->ip()),
        ]);

        // Códigos y tokens (2FA de admin, restablecer contraseña)
        \Illuminate\Support\Facades\RateLimiter::for('auth-code', fn (\Illuminate\Http\Request $r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(6)->by('code|' . strtolower((string) $r->input('email'))),
            \Illuminate\Cache\RateLimiting\Limit::perMinute(120)->by('code-ip|' . $r->ip()),
        ]);

        // Los listeners de app/Listeners (SaveNotificationListener, GenerateMatriculaAfterVerification,
        // SendWelcomeEmail) los registra Laravel automáticamente. No registrarlos aquí otra vez:
        // se ejecutaban dos veces y cada notificación se guardaba duplicada.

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
