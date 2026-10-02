<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ut_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('titulo', 255);
            $table->text('descripcion');
            $table->decimal('precio', 10, 2);
            $table->foreignId('categoria_id')->constrained('ut_market_categories')->restrictOnDelete();
            $table->enum('estado', ['disponible', 'agotado', 'descontinuado'])->default('disponible');
            $table->integer('stock')->nullable();
            $table->integer('vistas')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['created_by', 'estado', 'categoria_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ut_products');
    }
};
