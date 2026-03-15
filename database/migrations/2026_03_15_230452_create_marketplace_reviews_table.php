<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_reviews', function (Blueprint $table) {
            $table->id();
            
            // Vendedor siendo calificado
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            
            // Comprador que califica
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            
            // Producto relacionado (opcional - referencia)
            $table->foreignId('product_id')->nullable()->constrained('marketplace_products')->cascadeOnDelete();
            
            // Calificación
            $table->tinyInteger('calificacion')->unsigned(); // 1-5 estrellas
            $table->text('comentario')->nullable();
            
            $table->timestamps();
            
            // Un comprador solo puede calificar una vez por producto
            $table->unique(['buyer_id', 'product_id']);
            
            $table->index('seller_id');
            $table->index('buyer_id');
            $table->index('calificacion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_reviews');
    }
};