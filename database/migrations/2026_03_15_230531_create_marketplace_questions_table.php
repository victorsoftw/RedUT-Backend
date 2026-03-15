<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_questions', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('product_id')->constrained('marketplace_products')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // Quien pregunta
            
            $table->text('pregunta');
            $table->text('respuesta')->nullable();
            $table->timestamp('respondida_at')->nullable();
            
            $table->timestamps();
            
            $table->index('product_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_questions');
    }
};