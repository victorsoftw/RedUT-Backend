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
        Schema::create('blocked_ips', function (Blueprint $table) {
            $table->id();
            
            // IP bloqueada (RF-373)
            $table->string('ip_address', 45)->unique();
            
            // Superadmin que bloqueó (nullable porque puede ser bloqueo automático del sistema)
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();

            // Origen del bloqueo
            $table->enum('origen', ['manual', 'automatico'])->default('manual');
            
            // Razón del bloqueo
            $table->text('razon');
            
            // Tipo de bloqueo
            $table->enum('tipo', ['temporal', 'permanente'])->default('temporal');
            
            // Fechas
            $table->timestamp('blocked_at');
            $table->timestamp('expires_at')->nullable(); // Solo para bloqueos temporales
            
            // Estado
            $table->boolean('activo')->default(true);
            
            // Desbloqueo (si aplica)
            $table->foreignId('unblocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('unblocked_at')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Índices
            $table->index('ip_address');
            $table->index('activo');
            $table->index('expires_at');
            $table->index('tipo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocked_ips');
    }
};