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
        Schema::create('admin_notification_preferences', function (Blueprint $table) {
            $table->id();
            
            // Superadmin o Admin (RF-356)
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            
            // Preferencias de notificaciones (MÓDULO 6)
            $table->boolean('nueva_cuenta_admin')->default(true);        // RF-348
            $table->boolean('desactivacion_cuenta')->default(true);      // RF-349
            $table->boolean('logins_fallidos')->default(true);           // RF-350
            $table->boolean('ip_bloqueada')->default(true);              // RF-351
            $table->boolean('reporte_urgente')->default(true);           // RF-352
            $table->boolean('suspension_permanente')->default(true);     // RF-353
            $table->boolean('error_critico')->default(true);             // RF-354
            $table->boolean('almacenamiento_critico')->default(true);    // RF-355
            
            // Canales de notificación
            $table->boolean('notificar_en_app')->default(true);          // Notificaciones en panel
            $table->boolean('notificar_por_email')->default(true);       // Emails
            
            // Timestamps
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_notification_preferences');
    }
};