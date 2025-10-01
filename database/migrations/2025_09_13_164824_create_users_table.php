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
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('matricula')->nullable();
            $table->foreignId('carrera_id')->constrained('carreras')->cascadeOnDelete();
            $table->foreignId('direccion_academica_id')->constrained('direcciones_academicas')->cascadeOnDelete();
            $table->foreignId('rol_id')->default(2)->constrained('roles'); // estudiante por defecto
            $table->string('foto')->nullable();
            $table->enum('estado', ['activo', 'inactivo', 'egresado', 'baja'])->default('activo');
            //activo para estudiantes normales, que actualmente estuidan y/o usan la red social
            //inactivo para estudiantes que desactivaron su cuenta y ya no usan la red social temporalmente
            //egresado para estudiantes que han terminado completamente su carrera y con las reglas
            //de autenticación se calcula si ya egreso, por lo tanto cintaria como inacito o baja
            //baja para cuando el estudiante deja de estudiar definitivamente
            $table->string('admin_verification_code')->nullable();
            $table->rememberToken();
            $table->timestamps();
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
