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
       Schema::create('carrera_prefijos_matricula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('universidad_id')->constrained('universidades')->cascadeOnDelete();
            $table->foreignId('carrera_id')->constrained('carreras')->cascadeOnDelete();
            $table->string('prefijo', 10); // 'al05', 'al07', etc.
            $table->timestamps();
            $table->unique(['universidad_id','prefijo']);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('create_carrera_prefijos_matriculas_tables');
    }
};
