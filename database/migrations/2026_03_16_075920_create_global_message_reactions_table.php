<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('global_message_reactions', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('global_message_id')->constrained('global_messages')->cascadeOnDelete();
            
            $table->string('emoji', 10);
            
            $table->timestamps();
            
            // Un usuario solo puede reaccionar una vez por mensaje
            $table->unique(['user_id', 'global_message_id']);
            
            $table->index('global_message_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('global_message_reactions');
    }
};