<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabla de log de actividad para acciones de administradores, coordinadores y superadmin.
     */
    public function up(): void
    {
        // Tabla ya puede existir si fue creada directamente en la BD
        if (Schema::hasTable('activity_logs')) {
            return;
        }

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Usuario que realizó la acción (puede ser null si fue el sistema)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Tipo de acción realizada — VARCHAR(150) para soportar cualquier acción
            $table->string('tipo', 150)->index();

            // Descripción legible
            $table->text('descripcion');

            // Modelo y ID del recurso afectado (polimórfico simple)
            $table->string('modelo', 100)->nullable();
            $table->unsignedBigInteger('modelo_id')->nullable();

            // Datos de red
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            // Solo created_at (no updated_at)
            $table->timestamp('created_at')->useCurrent()->index();

            // Índices
            $table->index('user_id');
            $table->index(['modelo', 'modelo_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
