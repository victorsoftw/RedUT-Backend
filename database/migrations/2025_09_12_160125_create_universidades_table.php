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
        Schema::create('universidades', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nombre_corto')->nullable();
            $table->string('dominio')->unique(); // ejemplo utdelacosta.edu.mx
            $table->string('codigo')->unique();   // ejemplo 'utcosta'
            $table->string('patron_matricula')->nullable(); // regex como string
            $table->integer('longitud_prefijo')->default(4);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('universidades');
    }
};
