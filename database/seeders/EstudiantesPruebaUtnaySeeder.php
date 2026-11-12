<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\UserRegistrationService;
use Illuminate\Database\Seeder;

/**
 * SOLO PARA PRUEBAS EN LOCAL: crea estudiantes de la UT de Nayarit ya verificados
 * (sin correo de verificación), usando la misma lógica del registro real.
 *
 * Uso:  php artisan db:seed --class=EstudiantesPruebaUtnaySeeder
 *
 * No está en DatabaseSeeder, así que en producción nunca se ejecuta solo,
 * y además se niega a correr si APP_ENV no es "local".
 */
class EstudiantesPruebaUtnaySeeder extends Seeder
{
    /** Contraseña de prueba de estas cuentas (solo existen en tu base local). */
    private const PASSWORD = 'Prueba1234';

    public function run(UserRegistrationService $registro): void
    {
        if (!app()->environment('local')) {
            $this->command?->error('Este seeder solo se puede usar en local (APP_ENV=local).');
            return;
        }

        $estudiantes = [
            // Ingeniería en Alimentos (prefijo pa), 2.º año → TSU
            ['nombre' => 'Ana López',    'email' => 'pa-990001@utnay.edu.mx', 'anio_ingreso' => 2025],
            // Ingeniería en Alimentos, 3.er año → Ingeniería (misma carrera que Ana)
            ['nombre' => 'Carlos Ruiz',  'email' => 'pa-990002@utnay.edu.mx', 'anio_ingreso' => 2023],
            // Lic. en Gestión y Desarrollo Turístico (prefijo tu)
            ['nombre' => 'María Torres', 'email' => 'tu-990003@utnay.edu.mx', 'anio_ingreso' => 2024],
        ];

        foreach ($estudiantes as $e) {
            if (User::where('email', $e['email'])->exists()) {
                $this->command?->info("Ya existe: {$e['email']}");
                continue;
            }

            $datos = $registro->validateAndExtractData($e + ['password' => self::PASSWORD]);
            $registro->createUserFromData($datos, true); // true = ya verificado

            $this->command?->info("Creado: {$e['email']}  ({$datos['_carrera_nombre']}, {$datos['_nivel']})");
        }

        $this->command?->warn('Contraseña de las cuentas de prueba: ' . self::PASSWORD);
    }
}
