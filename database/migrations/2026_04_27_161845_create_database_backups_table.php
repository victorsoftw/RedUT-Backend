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
        Schema::create('database_backups', function (Blueprint $table) {
            $table->id();
            
            // Superadmin que generó el respaldo (RF-332)
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            
            // Información del respaldo
            $table->string('nombre_archivo', 255);
            $table->string('ruta_archivo', 500);
            $table->decimal('tamano_mb', 10, 2);
            
            // Tipo de respaldo
            $table->enum('tipo', ['manual', 'automatico'])->default('manual');
            
            // Metadatos
            $table->text('descripcion')->nullable();
            $table->integer('tablas_incluidas')->default(0); // Número de tablas respaldadas
            $table->integer('registros_totales')->default(0); // Total de registros
            
            // Estado del archivo
            $table->boolean('disponible')->default(true); // Si el archivo aún existe
            
            // Timestamps
            $table->timestamp('created_at');
            $table->timestamp('expires_at')->nullable(); // Fecha de expiración (opcional)
            
            // Índices
            $table->index('created_by');
            $table->index('tipo');
            $table->index('created_at');
            $table->index('disponible');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('database_backups');
    }
};