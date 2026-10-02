<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * C2-A: Agregar columna restringida a marketplace_categories.
     * La categoría "Alimentos y Bebidas" (id=1) queda restringida por defecto.
     * Los estudiantes no podrán publicar en categorías restringidas sin permiso de admin.
     */
    public function up(): void
    {
        Schema::table('marketplace_categories', function (Blueprint $table) {
            $table->boolean('restringida')->default(false)->after('nombre')
                  ->comment('Si true, requiere permiso de admin para publicar en esta categoría');
        });

        // Marcar "Alimentos y Bebidas" como restringida (id = 1)
        DB::table('marketplace_categories')->where('id', 1)->update(['restringida' => true]);
    }

    public function down(): void
    {
        Schema::table('marketplace_categories', function (Blueprint $table) {
            $table->dropColumn('restringida');
        });
    }
};
