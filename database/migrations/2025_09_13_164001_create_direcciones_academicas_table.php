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
        Schema::create('direcciones_academicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('universidad_id')->constrained('universidades')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('codigo')->nullable(); // ej 'ti', 'negocios'
            $table->unique(['universidad_id', 'nombre']);
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('direcciones_academicas');
    }
};
