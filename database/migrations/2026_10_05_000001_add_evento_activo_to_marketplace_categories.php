<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * C2-B: Columna evento_activo en marketplace_categories.
     * Cuando true, la restricción queda temporalmente levantada para TODOS los estudiantes.
     * Los admins de la UTC activan esto durante eventos universitarios (semana cultural,
     * día del estudiante, día del TSU, día del Ing, día del Lic, eventos deportivos, etc.)
     */
    public function up(): void
    {
        Schema::table('marketplace_categories', function (Blueprint $table) {
            $table->boolean('evento_activo')
                  ->default(false)
                  ->after('restringida')
                  ->comment('Desbloqueo global temporal por evento universitario (activa/desactiva el admin)');
        });
    }

    public function down(): void
    {
        Schema::table('marketplace_categories', function (Blueprint $table) {
            $table->dropColumn('evento_activo');
        });
    }
};
