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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo'); // new_follower, new_comment, like_post, mass_notification...
            $table->string('titulo')->nullable(); // Título para notificaciones masivas y de sistema
            $table->text('mensaje');
            $table->boolean('leida')->default(false);
            
            $table->string('related_type')->nullable(); // 'post', 'comment', 'user', etc.
            $table->unsignedBigInteger('related_id')->nullable(); // ID del recurso
            $table->json('data')->nullable(); // Datos extra (ej: nombre del usuario)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
