<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * C2-C: Solicitudes individuales de permiso para categorías restringidas.
     *
     * Un estudiante puede solicitar ser excepción para publicar en "Alimentos y Bebidas"
     * aunque no haya un evento activo (ej. estudiantes de gastronomía haciendo panes).
     * El admin de la UTC aprueba o rechaza; el estudiante recibe notificación.
     */
    public function up(): void
    {
        Schema::create('marketplace_permission_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');

            $table->foreignId('category_id')
                  ->constrained('marketplace_categories')
                  ->onDelete('cascade');

            $table->text('razon');

            $table->enum('status', ['pendiente', 'aprobada', 'rechazada', 'revocada'])
                  ->default('pendiente');

            $table->foreignId('reviewed_by')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');

            $table->timestamp('reviewed_at')->nullable();

            $table->string('admin_comment', 500)->nullable();

            $table->timestamps();

            // Un estudiante solo puede tener una solicitud activa por categoría.
            // Si es rechazada o revocada, puede reenviar (se actualiza el mismo registro).
            $table->unique(['user_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_permission_requests');
    }
};
