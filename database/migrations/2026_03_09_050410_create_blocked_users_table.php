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
        Schema::create('blocked_users', function (Blueprint $table) {
            $table->id();
            
            // Usuario que bloquea
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Usuario bloqueado
            $table->foreignId('blocked_user_id')->constrained('users')->cascadeOnDelete();
            
            $table->timestamps();
            
            // CONSTRAINT: No puede bloquearse a sí mismo, ni bloquear 2 veces
            $table->unique(['user_id', 'blocked_user_id']);
            
            // ÍNDICES
            $table->index('user_id');
            $table->index('blocked_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocked_users');
    }
};
