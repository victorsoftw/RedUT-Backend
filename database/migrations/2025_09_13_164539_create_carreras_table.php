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
        Schema::create('carreras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direccion_academica_id')->constrained('direcciones_academicas')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('codigo')->nullable()->unique(); // ej 'tsu_tidsm'
            $table->enum('estado', ['activo', 'eliminado', 'actualizado'])->default('activo');
            $table->softDeletes();
            $table->foreignId('nivel_estudio_id')->constrained('niveles_estudio')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carreras');
    }
};
