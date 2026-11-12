<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La tabla user_security_logs se usaba (modelo UserSecurityLog, panel de admin:
 * Logs → Seguridad y el detalle de cada usuario) pero nunca se creó en una migración,
 * así que esas pantallas respondían error 500.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_security_logs')) return;

        Schema::create('user_security_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 100);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_security_logs');
    }
};
