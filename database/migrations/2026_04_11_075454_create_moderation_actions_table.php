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
        Schema::create('moderation_actions', function (Blueprint $table) {
            $table->id();
            
            // Administrador que realizó la acción (RF-205, RF-206, RF-207, RF-208)
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            
            // Universidad del admin (separación multitenancy)
            $table->foreignId('universidad_id')->constrained('universidades')->cascadeOnDelete();
            
            // Contenido moderado (polimórfico)
            $table->string('target_type', 50); // 'post', 'comment', 'global_message', 'marketplace_product'
            $table->unsignedBigInteger('target_id'); // ID del contenido
            
            // Acción realizada
            $table->enum('action', ['hide', 'delete', 'restore']);
            
            // Razón de la moderación
            $table->text('reason')->nullable();
            
            // Timestamp
            $table->timestamp('created_at');
            
            // Índices
            $table->index('admin_id');
            $table->index('universidad_id');
            $table->index(['target_type', 'target_id'], 'idx_target');
            $table->index('action');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moderation_actions');
    }
};