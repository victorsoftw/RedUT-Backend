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
            // AGREGAR ENUM
            $table->enum('estado_sentimental', [
                'solter@',
                'en_relacion',
                'casad@',
                'divorciad@',
                'viud@',
                'es_complicado',
                'prefiero_no_decir']);
            $table->foreignId('actividad_extracurricular_id')->nullable()->constrained('actividades_extracurriculares');
            $table->string('telefono')->nullable();
            $table->string('genero')->nullable(); // masculino, femenino, otro
            $table->string('ubicacion')->nullable(); // ciudad o estado
            $table->string('website')->nullable();
            $table->boolean('show_email')->default(true);
            $table->boolean('show_phone')->default(false);
            $table->boolean('show_birthday')->default(false);
            $table->boolean('show_bio')->default(true);
            $table->boolean('show_genero')->default(true);
            $table->boolean('show_ubicacion')->default(true);
            $table->boolean('show_website')->default(true);
            $table->boolean('show_actividad')->default(true);
            $table->boolean('show_hobbies')->default(true);
            $table->boolean('show_sentimental')->default(true);
            $table->boolean('show_name')->default(true);
            $table->boolean('show_username')->default(true);
            $table->boolean('show_matricula')->default(true);
            $table->boolean('allow_messages_from_all')->default(true);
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
