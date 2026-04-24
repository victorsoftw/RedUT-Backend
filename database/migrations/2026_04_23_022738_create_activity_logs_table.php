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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            
            // Usuario que realizó la acción (NULL si fue el sistema)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            
            // Tipo de acción (RF-301 a RF-304)
            $table->enum('tipo', [
                'login',
                'logout',
                'registro',
                'cambio_password',
                'post_eliminado',
                'post_ocultado',
                'post_restaurado',
                'comentario_eliminado',
                'mensaje_global_eliminado',
                'producto_eliminado',
                'usuario_suspendido',
                'usuario_reactivado',
                'reporte_resuelto',
                'reporte_rechazado',
                'evento_creado',
                'evento_editado',
                'evento_eliminado',
                'noticia_creada',
                'noticia_editada',
                'noticia_eliminada'
            ]);
            
            // Descripción detallada
            $table->text('descripcion');
            
            // Modelo afectado (polimórfico)
            $table->string('modelo', 100)->nullable(); // Ej: "App\Models\Post"
            $table->unsignedBigInteger('modelo_id')->nullable();
            
            // Información de la sesión
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            
            // Timestamp
            $table->timestamp('created_at');
            
            // Índices
            $table->index('user_id');
            $table->index('tipo');
            $table->index('created_at');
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