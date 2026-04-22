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
        Schema::create('statistics_cache', function (Blueprint $table) {
            $table->id();
            
            // Universidad (RF-254 a RF-266)
            $table->foreignId('universidad_id')->constrained('universidades')->cascadeOnDelete();
            
            // Nombre de la métrica
            $table->string('metric_name', 100); // 'total_users', 'posts_today', 'active_users_week', etc.
            
            // Valor de la métrica (flexible - puede ser número, JSON, array)
            $table->json('metric_value');
            
            // Período de la métrica
            $table->enum('period', ['hourly', 'daily', 'weekly', 'monthly']);
            
            // Cuándo se calculó
            $table->timestamp('calculated_at');
            
            // Timestamps
            $table->timestamps();
            
            // Constraint único: una métrica por universidad por período
            $table->unique(['universidad_id', 'metric_name', 'period'], 'unique_metric');
            
            // Índices
            $table->index('universidad_id');
            $table->index('metric_name');
            $table->index('calculated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statistics_cache');
    }
};