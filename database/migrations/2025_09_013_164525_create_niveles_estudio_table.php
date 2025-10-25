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
        Schema::create('niveles_estudio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->index(); // ej 'tsu', 'ingenieria', 'licenciatura', 'maestria', 'doctorado'
            $table->text('descripcion')->nullable();
            $table->enum('estado', ['disponible', 'no_disponible', 'eliminado',])->default('disponible');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('niveles_estudio');
    }
};
