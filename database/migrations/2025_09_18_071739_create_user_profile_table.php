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
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('birthday')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('sentimental_status_id')->nullable()->constrained('sentimental_statuses');
            $table->foreignId('actividad_extracurricular_id')->nullable()->constrained('actividades_extracurriculares');
            $table->string('telefono')->nullable();
            $table->string('genero')->nullable(); // masculino, femenino, otro
            $table->string('ubicacion')->nullable(); // ciudad o estado
            $table->string('website')->nullable();
            $table->boolean('show_email')->default(true);
            $table->boolean('show_phone')->default(false);
            $table->boolean('show_birthday')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profile');
    }
};
