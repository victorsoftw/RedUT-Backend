<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dispositivos de sesión:
 * - user_agent pasa a TEXT: los navegadores internos de Instagram/Facebook mandan
 *   User-Agents de más de 255 caracteres y el login fallaba con error 500.
 * - device_id: identificador que el navegador guarda (localStorage) para reconocer
 *   el mismo equipo aunque el navegador se actualice y cambie su User-Agent.
 * - token_id: al cerrar sesión se borra el token; antes eso borraba también el
 *   dispositivo (cascade) y el siguiente login se tomaba como "dispositivo nuevo".
 *   Ahora solo se deja en null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_devices', function (Blueprint $table) {
            $table->text('user_agent')->nullable()->change();
        });

        Schema::table('user_devices', function (Blueprint $table) {
            $table->dropForeign(['token_id']);
            $table->foreign('token_id')->references('id')->on('personal_access_tokens')->nullOnDelete();
        });

        if (! Schema::hasColumn('user_devices', 'device_id')) {
            Schema::table('user_devices', function (Blueprint $table) {
                $table->string('device_id', 64)->nullable()->after('user_id');
                $table->index(['user_id', 'device_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('user_devices', function (Blueprint $table) {
            $table->dropForeign(['token_id']);
            $table->foreign('token_id')->references('id')->on('personal_access_tokens')->cascadeOnDelete();
        });

        if (Schema::hasColumn('user_devices', 'device_id')) {
            // Al quitar la columna, MySQL reduce el índice compuesto a (user_id),
            // que sigue sirviendo a la llave foránea de user_id.
            Schema::table('user_devices', function (Blueprint $table) {
                $table->dropColumn('device_id');
            });
        }
    }
};
