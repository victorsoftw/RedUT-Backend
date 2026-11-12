<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto de portada (banner) del perfil.
 * - foto_portada: ruta del archivo; null = se muestra el fondo verde por defecto.
 * - foto_portada_pos: posición vertical de la imagen (0 = arriba, 50 = centro, 100 = abajo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('user_profiles', 'foto_portada')) {
                $table->string('foto_portada', 255)->nullable()->after('website');
            }
            if (!Schema::hasColumn('user_profiles', 'foto_portada_pos')) {
                $table->unsignedTinyInteger('foto_portada_pos')->default(50)->after('foto_portada');
            }
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('user_profiles', 'foto_portada_pos')) {
                $table->dropColumn('foto_portada_pos');
            }
            if (Schema::hasColumn('user_profiles', 'foto_portada')) {
                $table->dropColumn('foto_portada');
            }
        });
    }
};
