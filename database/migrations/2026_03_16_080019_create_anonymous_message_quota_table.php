<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anonymous_message_quota', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('fecha');
            $table->integer('mensajes_anonimos')->default(0);
            
            $table->timestamps();
            
            $table->enum('chat_type', ['universidad', 'global'])->default('global');
            $table->unique(['user_id', 'chat_type', 'fecha'], 'anon_quota_unique');
            
            $table->index('user_id');
            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anonymous_message_quota');
    }
};