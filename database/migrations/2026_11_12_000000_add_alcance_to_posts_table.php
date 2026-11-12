<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alcance de cada publicación:
 *  - 'todas'       → la ven estudiantes de todas las universidades (feed "Todos")
 *  - 'universidad' → solo la ven estudiantes de la universidad del autor
 * Las publicaciones que ya existían quedan como 'todas' (así se veían hasta hoy).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('posts', 'alcance')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->string('alcance', 20)->default('todas')->after('texto');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('posts', 'alcance')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropColumn('alcance');
            });
        }
    }
};
