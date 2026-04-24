<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->constrained('posts')->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('messages')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('marketplace_products')->cascadeOnDelete(); 
            $table->foreignId('global_message_id')->nullable()->constrained('global_messages')->cascadeOnDelete(); 

            $table->enum('tipo_reporte', ['usuario', 'post', 'comentario', 'mensaje', 'producto', 'chat_global']); 

            $table->enum('razon', [
                'contenido_sexual',
                'acoso_bullying',
                'lenguaje_ofensivo',
                'spam',
                'desinformacion',
                'suplantacion',
                'otro'
            ])->nullable();

            $table->text('descripcion')->nullable();
            $table->text('motivo')->nullable();
            $table->enum('estado', ['pendiente', 'en_revision', 'resuelto', 'rechazado'])->default('pendiente');

            // RF-269: Notas internas del admin
            $table->text('notas_admin')->nullable()->after('descripcion');
            
            // Admin que resolvió el reporte
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->nullOnDelete()->after('estado');
            
            // Cuándo se resolvió
            $table->timestamp('resuelto_at')->nullable()->after('resuelto_por');
                        
            $table->timestamps();

            // Índices
            $table->index('razon');
            $table->index('resuelto_por');
            $table->index('resuelto_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};