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
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            
            // Clave de configuración (única)
            $table->string('key', 100)->unique();
            
            // Valor de configuración
            $table->text('value')->nullable();
            
            // Tipo de dato para casteo
            $table->enum('tipo', ['string', 'integer', 'boolean', 'json'])->default('string');
            
            // Descripción de la configuración
            $table->string('descripcion', 255)->nullable();
            
            // Grupo de configuración (para organizar en el panel)
            $table->string('grupo', 50)->default('general'); // general, backups, maintenance, security
            
            // Última modificación
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            
            // Timestamps
            $table->timestamps();
            
            // Índices
            $table->index('grupo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};