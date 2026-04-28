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
        
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('apellidos')->nullable();
            $table->string('username')->unique();

            // ejemplo de alumno ut de la costa: al05-023-0323@utdelacosta.edu.mx 
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // Para autenticación con Google
            $table->string('google_id')->nullable();
            $table->text('google_token')->nullable();

            // ejemplo: 05-023-0323, se extrae automaticamente cuando se verifica en por email
            $table->string('matricula')->nullable();

            // Relaciones jerárquicas (mantén coherencia con eventos del modelo)
            $table->foreignId('universidad_id')->nullable()->constrained('universidades')->nullOnDelete();
            $table->foreignId('direccion_academica_id')->nullable()->constrained('direcciones_academicas')->nullOnDelete();
            // FK hacia su carrera que ya esta ligada a su direccion académica
            $table->foreignId('carrera_id')->constrained('carreras')->cascadeOnDelete();
            $table->foreignId('rol_id')->default(4)->constrained('roles'); // estudiante por defecto
            $table->year('anio_ingreso')->nullable();
             // campos académicos necesarios
            $table->date('fecha_ingreso')->nullable();
            $table->date('fecha_graduacion_esperada')->nullable();
            $table->integer('duracion_plan_meses')->nullable();
            $table->enum('nivel_actual', ['TSU', 'Ingeniería', 'Licenciatura']);

            $table->string('foto')->nullable();
            $table->enum('estado', ['activo', 'inactivo', 'egresado', 'baja'])->default('activo');
            //activo para estudiantes normales, que actualmente estuidan y/o usan la red social
            //inactivo para estudiantes que desactivaron su cuenta y ya no usan la red social temporalmente
            //egresado para estudiantes que han terminado completamente su carrera y con las reglas
            //de autenticación se calcula si ya egreso
            //baja para cuando el estudiante deja de estudiar definitivamente asi que se elimina/deactiva 
            //su cuenta o deja de usar la red social

            $table->boolean('activo')->default(true);

            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('is_online')->default(false);
            
            $table->string('admin_verification_code')->nullable();
            $table->rememberToken();
            $table->softDeletes(); // permite desactivar/reactivar cuentas
            $table->timestamps();

            // Índices útiles
            $table->index(['matricula', 'username']);
            $table->index('fecha_graduacion_esperada');
            $table->index('email_verified_at');
            $table->index('nivel_actual');
        });
    }
        
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
