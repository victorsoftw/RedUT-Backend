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
        Schema::create('post_images', function (Blueprint $table) {
    $table->id();
    $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
    
    // IMAGEN
    $table->string('imagen_url');
    
    // ORDEN (1-4 para límite de 4 imágenes)
    $table->tinyInteger('orden')->default(1);
    
    // SOFT DELETE (por si borran imagen individual)
    $table->softDeletes();
    $table->timestamps();
    
    // ÍNDICES
    $table->index('post_id');
    $table->index('orden');
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_images');
    }
};
