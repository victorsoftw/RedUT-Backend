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
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('texto', 600)->nullable(); // Permitir NULL para publicaciones con puro texto, sin imagenes
            $table->boolean('tiene_video')->default(false);
            $table->enum('estado', ['activo', 'oculto'])->default('activo');
            $table->foreignId('oculta_por')->nullable()->constrained('users')->after('oculta'); // Admin que ocultó
            $table->timestamp('oculta_at')->nullable()->after('oculta_por'); // Cuándo se ocultó
            $table->text('razon_ocultar')->nullable()->after('oculta_at'); // Motivo
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
