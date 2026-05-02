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
        Schema::create('failed_login_attempts', function (Blueprint $table) {
            $table->id();

            // Email con el que se intentó acceder
            $table->string('email')->index();

            // Usuario si existe (puede que el email no corresponda a nadie)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Datos de la solicitud
            $table->string('ip_address', 45)->index();
            $table->text('user_agent')->nullable();

            // Razón del fallo (credenciales_incorrectas, cuenta_suspendida, ip_bloqueada, etc.)
            $table->string('razon', 100)->nullable();

            // Solo created_at, no updated_at
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('failed_login_attempts');
    }
};
