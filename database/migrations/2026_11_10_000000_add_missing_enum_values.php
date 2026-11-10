<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Valores que el código ya usa pero la base de datos no aceptaba (error 500):
 * - users.estado 'suspendido': al suspender a un estudiante desde el panel de sanciones.
 * - mass_notifications.destinatarios 'individual': notificación a un solo usuario.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY estado ENUM('activo','inactivo','egresado','baja','suspendido') NOT NULL DEFAULT 'activo'");
        DB::statement("ALTER TABLE mass_notifications MODIFY destinatarios ENUM('todos','por_carrera','por_direccion','individual') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE users SET estado = 'activo' WHERE estado = 'suspendido'");
        DB::statement("ALTER TABLE users MODIFY estado ENUM('activo','inactivo','egresado','baja') NOT NULL DEFAULT 'activo'");
        DB::statement("DELETE FROM mass_notifications WHERE destinatarios = 'individual'");
        DB::statement("ALTER TABLE mass_notifications MODIFY destinatarios ENUM('todos','por_carrera','por_direccion') NOT NULL");
    }
};
