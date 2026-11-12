<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Varias universidades en RedUT:
 *  - registro_abierto: permite activar o pausar el registro de una UT sin borrar nada.
 *  - ejemplo_correo:   ejemplo que se muestra al estudiante si escribe mal su correo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('universidades', function (Blueprint $table) {
            if (!Schema::hasColumn('universidades', 'registro_abierto')) {
                $table->boolean('registro_abierto')->default(true)->after('longitud_prefijo');
            }
            if (!Schema::hasColumn('universidades', 'ejemplo_correo')) {
                $table->string('ejemplo_correo')->nullable()->after('registro_abierto');
            }
        });
    }

    public function down(): void
    {
        Schema::table('universidades', function (Blueprint $table) {
            foreach (['ejemplo_correo', 'registro_abierto'] as $col) {
                if (Schema::hasColumn('universidades', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
