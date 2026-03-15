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
       Schema::create('message_requests', function (Blueprint $table) {
            $table->id();
            
            // Usuario que envía solicitud
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            
            // Usuario que recibe solicitud
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            
            // Estado
            $table->enum('status', ['pending', 'accepted', 'rejected'])->default('pending');
            
            // Contador de mensajes enviados sin aceptar (máx 2)
            $table->integer('messages_count')->default(0);
            
            // Timestamps
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
            
            // CONSTRAINT
            $table->unique(['sender_id', 'receiver_id']);
            
            // ÍNDICES
            $table->index('sender_id');
            $table->index('receiver_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_requests');
    }
};
