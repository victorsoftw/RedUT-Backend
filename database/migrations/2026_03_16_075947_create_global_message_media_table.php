<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('global_message_media', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('global_message_id')->constrained('global_messages')->cascadeOnDelete();
            
            $table->enum('tipo', ['imagen', 'video']);
            $table->string('media_url');
            $table->decimal('tamano_mb', 8, 2)->nullable();
            $table->integer('duracion_segundos')->nullable(); // Para videos
            
            $table->timestamps();
            
            $table->index('global_message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('global_message_media');
    }
};