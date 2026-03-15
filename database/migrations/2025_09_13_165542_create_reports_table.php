<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->constrained('posts')->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('messages')->cascadeOnDelete();

            $table->enum('tipo_reporte', ['usuario', 'post', 'comentario', 'mensaje'])->default('usuario');
            
            // Razón predefinida
            $table->enum('razon', [
                'contenido_sexual',
                'acoso_bullying',
                'lenguaje_ofensivo',
                'spam',
                'desinformacion',
                'suplantacion',
                'otro'
            ])->nullable();

            // Descripción adicional (opcional)
            $table->text('descripcion')->nullable();

            // Mantener motivo como texto libre (backward compatibility)
            // O mejor: renombrar 'motivo' a 'descripcion'

            $table->enum('estado', ['pendiente', 'revisado', 'resuelto'])->default('pendiente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
