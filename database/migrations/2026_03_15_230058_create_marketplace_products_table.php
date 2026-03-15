<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_products', function (Blueprint $table) {
            $table->id();
            
            // Vendedor
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Información básica
            $table->string('titulo', 255);
            $table->text('descripcion');
            
            // Precio
            $table->decimal('precio', 10, 2);
            $table->enum('moneda', ['MXN', 'USD'])->default('MXN');
            
            // Categoría
            $table->foreignId('category_id')->constrained('marketplace_categories')->cascadeOnDelete();
            
            // Tipo
            $table->enum('tipo', ['producto', 'servicio'])->default('producto');
            
            // Estado
            $table->enum('estado', ['disponible', 'vendido', 'agotado', 'reservado'])->default('disponible');
            
            // Condición (solo para productos)
            $table->enum('condicion', ['nuevo', 'usado', 'reacondicionado'])->nullable();
            
            // Ubicación (opcional)
            $table->string('ubicacion')->nullable();
            
            // Métricas
            $table->integer('vistas')->default(0);
            
            $table->timestamps();
            $table->softDeletes();
            
            // ÍNDICES
            $table->index('user_id');
            $table->index('category_id');
            $table->index('estado');
            $table->index('tipo');
            $table->index('vistas');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_products');
    }
};