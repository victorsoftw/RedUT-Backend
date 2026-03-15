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
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->onDelete('cascade');
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->text('contenido')->nullable();
            $table->boolean('tiene_multimedia')->default(false);
            $table->boolean('leido')->default(false);
            $table->timestamp('leido_at')->nullable();
            $table->json('deleted_by')->nullable(); // [user_id_1, user_id_2]
            $table->timestamp('deleted_for_all_at')->nullable();
            $table->foreignId('reply_to_message_id')->nullable()->constrained('messages')->cascadeOnDelete();

            $table->boolean('editado')->default(false);
            $table->timestamp('editado_at')->nullable();
            $table->text('contenido_original')->nullable(); // Guardar versión original

            $table->timestamps();
            
            $table->index('conversation_id');
            $table->index('sender_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
